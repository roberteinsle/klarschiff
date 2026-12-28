<?php

namespace App\Services;

use App\Models\ChecklistItem;
use App\Models\Property;
use App\Models\Shift;
use App\Models\ShiftChecklistItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Checklist templates per property and the copy a cleaner works through in a
 * shift. All changes go through here, after the rights check.
 */
class ChecklistService
{
    public const FIELDS = ['section', 'title', 'hint', 'reference_photo_path', 'requires_photo', 'target_minutes', 'repeat_every', 'reminder_minutes', 'reminder_text', 'blocks_following', 'allows_defect'];

    /** Largest interval: "every 100th cleaning". */
    public const MAX_REPEAT = 100;

    public const MAX_MINUTES = 600;

    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private ActivityLogger $logger) {}

    // ---------------------------------------------------------------------
    // Template
    // ---------------------------------------------------------------------

    /**
     * Adds a point at the end of the property's checklist.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Property $property, array $data): ChecklistItem
    {
        $this->authorizeProperty($actor, $property);

        $item = new ChecklistItem($this->validItem($data));
        $item->forceFill([
            'company_id' => $property->company_id,
            'property_id' => $property->getKey(),
            'position' => $this->nextPosition($property),
        ])->save();

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, ChecklistItem $item, array $data): ChecklistItem
    {
        if (! $actor->can('update', $item)) {
            throw new AuthorizationException;
        }

        $old = $item->reference_photo_path;
        $item->fill($this->validItem($data))->save();

        if ($old !== null && $old !== $item->reference_photo_path) {
            $this->disk()->delete($old);
        }

        return $item;
    }

    public function delete(User $actor, ChecklistItem $item): void
    {
        if (! $actor->can('delete', $item)) {
            throw new AuthorizationException;
        }

        $photo = $item->reference_photo_path;
        $item->delete();

        if ($photo !== null) {
            $this->disk()->delete($photo);
        }
    }

    /**
     * Puts the points into the given order. Ids of other properties are ignored.
     *
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorder(User $actor, Property $property, array $orderedIds): void
    {
        $this->authorizeProperty($actor, $property);

        DB::transaction(function () use ($property, $orderedIds): void {
            foreach (array_values($orderedIds) as $position => $id) {
                ChecklistItem::query()
                    ->where('property_id', $property->getKey())
                    ->whereKey((int) $id)
                    ->update(['position' => $position + 1]);
            }
        });
    }

    /**
     * Moves a point one place up (-1) or down (+1). Positions are renumbered 1..n.
     */
    public function move(User $actor, ChecklistItem $item, int $direction): void
    {
        if (! $actor->can('update', $item)) {
            throw new AuthorizationException;
        }

        $ids = $item->property->checklistItems()->pluck('id')->all();
        $index = array_search($item->getKey(), $ids, true);
        $target = $index === false ? false : $index + ($direction < 0 ? -1 : 1);

        if ($target === false || $target < 0 || $target >= count($ids)) {
            return;
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        $this->reorder($actor, $item->property, $ids);
    }

    /**
     * Copies the checklist of another property of the same company, photos included.
     * Returns the number of copied points.
     */
    public function copyFrom(User $actor, Property $target, Property $source, bool $replace): int
    {
        $this->authorizeProperty($actor, $target);
        $this->authorizeProperty($actor, $source);

        if ($source->company_id !== $target->company_id || $source->is($target)) {
            throw ValidationException::withMessages(['source' => __('Bitte wähle ein anderes Mietobjekt derselben Firma.')]);
        }

        $rows = $source->checklistItems()->get()->map(fn (ChecklistItem $item): array => [
            'section' => $item->section,
            'title' => $item->title,
            'hint' => $item->hint,
            'requires_photo' => $item->requires_photo,
            'target_minutes' => $item->target_minutes,
            'repeat_every' => $item->repeat_every,
            'reminder_minutes' => $item->reminder_minutes,
            'reminder_text' => $item->reminder_text,
            'blocks_following' => $item->blocks_following,
            'allows_defect' => $item->allows_defect,
            'photo' => $item->reference_photo_path !== null && $this->disk()->exists($item->reference_photo_path)
                ? $this->disk()->get($item->reference_photo_path)
                : null,
        ])->all();

        return $this->storeRows($target, $rows, $replace);
    }

    /**
     * Imports points read by ChecklistImporter. Returns the number of imported points.
     *
     * @param  list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes?: ?int, repeat_every?: ?int, blocks_following?: bool, allows_defect?: bool, reminder_minutes?: ?int, reminder_text?: ?string, photo: ?string}>  $rows
     */
    public function import(User $actor, Property $property, array $rows, bool $replace): int
    {
        $this->authorizeProperty($actor, $property);

        foreach ($rows as $i => $row) {
            $this->validItem(Arr::except($row, ['photo']), 'Zeile '.($i + 1).': ');
        }

        return $this->storeRows($property, $rows, $replace);
    }

    /**
     * Adds a point and puts it at the given place (1 = first). Without a place it goes to the end.
     *
     * @param  array<string, mixed>  $data
     */
    public function insertAt(User $actor, Property $property, array $data, ?int $position): ChecklistItem
    {
        return DB::transaction(function () use ($actor, $property, $data, $position): ChecklistItem {
            $item = $this->create($actor, $property, $data);

            if ($position !== null) {
                $this->moveTo($actor, $item, $position);
            }

            return $item->refresh();
        });
    }

    /**
     * Moves a point to the given place (1 = first, beyond the end = last). Positions are renumbered 1..n.
     */
    public function moveTo(User $actor, ChecklistItem $item, int $position): void
    {
        if (! $actor->can('update', $item)) {
            throw new AuthorizationException;
        }

        $this->reorder($actor, $item->property, $this->orderWithMoved($item, $position));
    }

    /**
     * The ids of the property's points in order, with the point moved to the given place.
     *
     * @return list<int>
     */
    public function orderWithMoved(ChecklistItem $item, int $position): array
    {
        $ids = array_values(array_filter(
            $item->property->checklistItems()->pluck('id')->all(),
            fn (int $id): bool => $id !== $item->getKey(),
        ));
        $index = max(0, min(count($ids), $position - 1));
        array_splice($ids, $index, 0, [$item->getKey()]);

        return $ids;
    }

    /**
     * Replaces the whole checklist, e.g. with a list read by ChecklistImporter::parse().
     * A new point with the same section and text as an old one keeps its reference
     * photo. Returns the number of points and of kept photos.
     *
     * @param  list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes?: ?int, repeat_every?: ?int, blocks_following?: bool, allows_defect?: bool, reminder_minutes?: ?int, reminder_text?: ?string, photo: ?string}>  $rows
     * @return array{items: int, photos_kept: int}
     */
    public function replace(User $actor, Property $property, array $rows): array
    {
        $this->authorizeProperty($actor, $property);

        $photos = $this->photosByKey($property);
        $kept = 0;

        foreach ($rows as $i => $row) {
            $path = $photos[self::matchKey($row['section'], $row['title'])] ?? null;

            if ($row['photo'] === null && $path !== null && $this->disk()->exists($path)) {
                $rows[$i]['photo'] = $this->disk()->get($path);
                $kept++;
            }
        }

        return ['items' => $this->import($actor, $property, $rows, true), 'photos_kept' => $kept];
    }

    /**
     * Reference photo paths of the property's points, keyed like matchKey().
     *
     * @return array<string, string>
     */
    public function photosByKey(Property $property): array
    {
        return $property->checklistItems()
            ->whereNotNull('reference_photo_path')
            ->get()
            ->mapWithKeys(fn (ChecklistItem $item): array => [self::matchKey($item->section, $item->title) => (string) $item->reference_photo_path])
            ->all();
    }

    /**
     * Section and text, case and spacing ignored: how a replaced point finds its old photo.
     */
    public static function matchKey(?string $section, string $title): string
    {
        $normalize = fn (?string $value): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $value)));

        return $normalize($section)."\n".$normalize($title);
    }

    /**
     * Checks a point's data like create() and update() do, without saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function validate(array $data, string $prefix = ''): array
    {
        return $this->validItem($data, $prefix);
    }

    // ---------------------------------------------------------------------
    // Shift
    // ---------------------------------------------------------------------

    /**
     * Copies the property's checklist into the shift when the cleaner opens it.
     * Until the first point is ticked, the copy follows the template (e.g. a
     * checklist imported after the cleaner first looked). From then on later
     * edits of the template no longer change this cleaning.
     *
     * Interval points (repeat_every = n) are only copied into every n-th
     * cleaning of the property, see cleaningNumber().
     */
    public function start(User $cleaner, Shift $shift): Shift
    {
        $this->authorizeWork($cleaner, $shift);

        if ($shift->isCompleted() || ($shift->checklist_started_at !== null && $this->hasProgress($shift))) {
            return $shift;
        }

        DB::transaction(function () use ($shift): void {
            $locked = Shift::query()->whereKey($shift->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isCompleted() || ($locked->checklist_started_at !== null && $this->hasProgress($locked))) {
                return;
            }

            $number = $this->cleaningNumber($locked);
            $template = $locked->property->checklistItems()->get()
                ->filter(fn (ChecklistItem $item): bool => $item->isDueInCleaning($number))
                ->values();

            if ($locked->checklist_started_at !== null && $this->signature($template) === $this->signature($locked->checklistItems()->get())) {
                return;
            }

            $locked->checklistItems()->delete();

            $position = 0;
            foreach ($template as $item) {
                $copy = new ShiftChecklistItem;
                $copy->forceFill([
                    'shift_id' => $locked->getKey(),
                    'company_id' => $locked->company_id,
                    'checklist_item_id' => $item->getKey(),
                    'section' => $item->section,
                    'title' => $item->title,
                    'hint' => $item->hint,
                    'requires_photo' => $item->requires_photo,
                    'target_minutes' => $item->target_minutes,
                    'repeat_every' => $item->repeat_every,
                    'reminder_minutes' => $item->reminder_minutes,
                    'reminder_text' => $item->reminder_text,
                    'blocks_following' => $item->blocks_following,
                    'allows_defect' => $item->allows_defect,
                    'position' => ++$position,
                ])->save();
            }

            $locked->forceFill(['checklist_started_at' => $locked->checklist_started_at ?? now()])->save();
        });

        return $shift->refresh();
    }

    /**
     * Which cleaning of the property this shift is: the completed cleanings of
     * the property plus one. Cancelled or unfinished shifts do not count, so an
     * interval point is not lost when a shift falls through.
     */
    public function cleaningNumber(Shift $shift): int
    {
        return Shift::query()
            ->where('property_id', $shift->property_id)
            ->whereNotNull('completed_at')
            ->whereKeyNot($shift->getKey())
            ->count() + 1;
    }

    /**
     * Whether the cleaner has ticked anything or taken a photo in this shift.
     */
    private function hasProgress(Shift $shift): bool
    {
        return $shift->checklistItems()
            ->where(fn ($q) => $q->whereNotNull('checked_at')->orWhereNotNull('photo_path')->orWhereNotNull('defect_reported_at'))
            ->exists();
    }

    /**
     * Compares template and shift copy by content, so an unchanged list is not copied again.
     *
     * @param  Collection<int, ChecklistItem>|Collection<int, ShiftChecklistItem>  $items
     */
    private function signature(Collection $items): string
    {
        return hash('sha256', (string) json_encode($items->map(fn (ChecklistItem|ShiftChecklistItem $item): array => [
            $item instanceof ChecklistItem ? $item->getKey() : $item->checklist_item_id,
            $item->section,
            $item->title,
            $item->hint,
            $item->requires_photo,
            $item->target_minutes,
            $item->repeat_every,
            $item->reminder_minutes,
            $item->reminder_text,
            $item->blocks_following,
            $item->allows_defect,
        ])->values()->all()));
    }

    public function check(User $cleaner, ShiftChecklistItem $item, bool $checked): ShiftChecklistItem
    {
        $this->authorizeChange($cleaner, $item->shift);
        $this->ensureUnlocked($item);

        if ($checked && $item->requires_photo && $item->photo_path === null) {
            throw ValidationException::withMessages(['photo' => __('Für diesen Punkt brauchst du ein Foto.')]);
        }

        $item->forceFill([
            'checked_at' => $checked ? ($item->checked_at ?? now()) : null,
            'checked_by' => $checked ? ($item->checked_by ?? $cleaner->getKey()) : null,
        ])->save();

        return $item;
    }

    /**
     * Deletes the photo files of shifts and template points that are being deleted. The rows
     * go by foreign key, files need this. Runs once the deletion is committed.
     *
     * @param  iterable<int>  $shiftIds
     * @param  iterable<string|null>  $referencePhotos
     */
    public function deletePhotosAfterCommit(iterable $shiftIds, iterable $referencePhotos = []): void
    {
        $directories = collect($shiftIds)
            ->map(fn (int $id): string => config('klarschiff.checklists.photo_directory').'/'.$id)
            ->all();
        $files = collect($referencePhotos)->filter()->values()->all();

        DB::afterCommit(function () use ($directories, $files): void {
            foreach ($directories as $directory) {
                $this->disk()->deleteDirectory($directory);
            }

            $this->disk()->delete($files);
        });
    }

    /**
     * Stores the cleaner's photo for a point and ticks it.
     */
    public function attachPhoto(User $cleaner, ShiftChecklistItem $item, UploadedFile $file): ShiftChecklistItem
    {
        $this->authorizeChange($cleaner, $item->shift);
        $this->ensureUnlocked($item);

        $old = $item->photo_path;
        $path = $this->storeShiftPhoto($item, $file);

        $item->forceFill([
            'photo_path' => $path,
            'checked_at' => $item->checked_at ?? now(),
            'checked_by' => $item->checked_by ?? $cleaner->getKey(),
        ])->save();

        if ($old !== null) {
            $this->disk()->delete($old);
        }

        return $item;
    }

    /**
     * The cleaner reports a defect at a point that allows it (e.g. "Ladekabel
     * defekt"). The point then counts as done, so the flat can still be reported
     * ready; the landlord sees the defect at the shift and in the log.
     */
    public function reportDefect(User $cleaner, ShiftChecklistItem $item, ?string $note, ?UploadedFile $file): ShiftChecklistItem
    {
        $this->authorizeChange($cleaner, $item->shift);
        $this->ensureUnlocked($item);

        if (! $item->allows_defect) {
            throw ValidationException::withMessages(['defect' => __('Für diesen Punkt kannst du keinen Mangel melden.')]);
        }

        $valid = Validator::make(['note' => $note], ['note' => ['required', 'string', 'max:2000']], [], [
            'note' => __('Mangel'),
        ])->validate();

        $old = $item->defect_photo_path;
        $path = $file !== null ? $this->storeShiftPhoto($item, $file, 'defect_photo') : $old;

        $item->forceFill([
            'defect_note' => trim($valid['note']),
            'defect_photo_path' => $path,
            'defect_reported_at' => $item->defect_reported_at ?? now(),
            'checked_at' => $item->checked_at ?? now(),
            'checked_by' => $item->checked_by ?? $cleaner->getKey(),
        ])->save();

        if ($old !== null && $old !== $path) {
            $this->disk()->delete($old);
        }

        $this->logger->log('defect', $item->shift, __('Mangel in :property bei „:item“: :note', [
            'property' => $item->shift->property->name,
            'item' => $item->title,
            'note' => $item->defect_note,
        ]));

        return $item;
    }

    /**
     * Takes a defect report back. The point is open again and has to be ticked.
     */
    public function clearDefect(User $cleaner, ShiftChecklistItem $item): ShiftChecklistItem
    {
        $this->authorizeChange($cleaner, $item->shift);
        $this->ensureUnlocked($item);

        if (! $item->hasDefect()) {
            return $item;
        }

        $photo = $item->defect_photo_path;
        $item->forceFill([
            'defect_note' => null,
            'defect_photo_path' => null,
            'defect_reported_at' => null,
            'checked_at' => null,
            'checked_by' => null,
        ])->save();

        if ($photo !== null) {
            $this->disk()->delete($photo);
        }

        return $item;
    }

    /**
     * Points that are locked because an earlier "zuerst erledigen" point is not done
     * yet, keyed by point id, with the blocking point as value.
     *
     * @param  Collection<int, ShiftChecklistItem>  $items  in working order
     * @return array<int, ShiftChecklistItem>
     */
    public function lockedBy(Collection $items): array
    {
        $locked = [];
        $gate = null;

        foreach ($items->sortBy('position') as $item) {
            if ($gate !== null) {
                $locked[$item->getKey()] = $gate;

                continue;
            }

            if ($item->blocks_following && ! $item->isDone()) {
                $gate = $item;
            }
        }

        return $locked;
    }

    public function saveReport(User $cleaner, Shift $shift, ?string $report): Shift
    {
        $this->authorizeChange($cleaner, $shift);

        Validator::make(['report' => $report], ['report' => ['nullable', 'string', 'max:5000']], [], [
            'report' => __('Mängel und Hinweise'),
        ])->validate();

        $shift->forceFill(['cleaner_report' => filled($report) ? trim($report) : null])->save();

        return $shift;
    }

    /**
     * Points that still block "Wohnung ist bereit": not ticked, or a required photo is missing.
     *
     * @return Collection<int, ShiftChecklistItem>
     */
    public function missing(Shift $shift): Collection
    {
        return $shift->checklistItems
            ->filter(fn (ShiftChecklistItem $item): bool => ! $item->isDone())
            ->values();
    }

    /**
     * The cleaner reports the flat as ready. Only when nothing is missing.
     */
    public function complete(User $cleaner, Shift $shift): Shift
    {
        $this->authorizeWork($cleaner, $shift);

        if ($shift->isCompleted()) {
            throw ValidationException::withMessages(['complete' => __('Die Reinigung ist schon abgeschlossen.')]);
        }

        $this->start($cleaner, $shift);

        $missing = $this->missing($shift->load('checklistItems'));

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'complete' => __('Noch offen: :items', ['items' => $missing->take(5)->pluck('title')->join(', ').($missing->count() > 5 ? ' …' : '')]),
            ]);
        }

        $shift->forceFill(['completed_at' => now(), 'completed_by' => $cleaner->getKey()])->save();
        $this->logger->log('completed', $shift, __(':property ist bereit für den nächsten Gast.', ['property' => $shift->property->name]));

        return $shift;
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validItem(array $data, string $prefix = ''): array
    {
        $directory = preg_quote((string) config('klarschiff.checklists.reference_directory'), '/');

        $valid = Validator::make($data, [
            'section' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:500'],
            'hint' => ['nullable', 'string', 'max:2000'],
            // Only paths in the reference folder, as written by the upload field.
            'reference_photo_path' => ['nullable', 'string', 'max:255', 'not_regex:/\.\./', 'regex:/^'.$directory.'\/[A-Za-z0-9._\/-]+$/'],
            'requires_photo' => ['nullable', 'boolean'],
            'target_minutes' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_MINUTES],
            'repeat_every' => ['nullable', 'integer', 'min:2', 'max:'.self::MAX_REPEAT],
            'reminder_minutes' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_MINUTES],
            'reminder_text' => ['nullable', 'string', 'max:120'],
            'blocks_following' => ['nullable', 'boolean'],
            'allows_defect' => ['nullable', 'boolean'],
        ], [], [
            'section' => $prefix.__('Abschnitt'),
            'title' => $prefix.__('Punkt'),
            'hint' => $prefix.__('Hinweis'),
            'reference_photo_path' => $prefix.__('Referenzfoto'),
            'requires_photo' => $prefix.__('Foto nötig'),
            'target_minutes' => $prefix.__('Sollzeit'),
            'repeat_every' => $prefix.__('Nur jede n-te Reinigung'),
            'reminder_minutes' => $prefix.__('Erinnerung nach'),
            'reminder_text' => $prefix.__('Erinnerungstext'),
            'blocks_following' => $prefix.__('Zuerst erledigen'),
            'allows_defect' => $prefix.__('Mangel melden möglich'),
        ])->validate();

        return [
            'section' => filled($valid['section'] ?? null) ? trim($valid['section']) : null,
            'title' => trim($valid['title']),
            'hint' => filled($valid['hint'] ?? null) ? trim($valid['hint']) : null,
            'reference_photo_path' => $valid['reference_photo_path'] ?? null,
            'requires_photo' => (bool) ($valid['requires_photo'] ?? false),
            'target_minutes' => isset($valid['target_minutes']) ? (int) $valid['target_minutes'] : null,
            'repeat_every' => isset($valid['repeat_every']) ? (int) $valid['repeat_every'] : null,
            'reminder_minutes' => isset($valid['reminder_minutes']) ? (int) $valid['reminder_minutes'] : null,
            'reminder_text' => isset($valid['reminder_minutes']) && filled($valid['reminder_text'] ?? null) ? trim($valid['reminder_text']) : null,
            'blocks_following' => (bool) ($valid['blocks_following'] ?? false),
            'allows_defect' => (bool) ($valid['allows_defect'] ?? false),
        ];
    }

    /**
     * @param  list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes?: ?int, repeat_every?: ?int, blocks_following?: bool, allows_defect?: bool, reminder_minutes?: ?int, reminder_text?: ?string, photo: ?string}>  $rows
     */
    private function storeRows(Property $property, array $rows, bool $replace): int
    {
        $written = [];

        try {
            DB::transaction(function () use ($property, $rows, $replace, &$written): void {
                if ($replace) {
                    foreach ($property->checklistItems()->get() as $item) {
                        $photo = $item->reference_photo_path;
                        $item->delete();
                        if ($photo !== null) {
                            DB::afterCommit(fn () => $this->disk()->delete($photo));
                        }
                    }
                }

                $position = $this->nextPosition($property);

                foreach ($rows as $row) {
                    $path = null;
                    if ($row['photo'] !== null) {
                        $path = $this->storeReferencePhoto($property, $row['photo']);
                        $written[] = $path;
                    }

                    $item = new ChecklistItem([
                        'section' => filled($row['section']) ? trim((string) $row['section']) : null,
                        'title' => trim($row['title']),
                        'hint' => filled($row['hint']) ? trim((string) $row['hint']) : null,
                        'reference_photo_path' => $path,
                        'requires_photo' => $row['requires_photo'],
                        'target_minutes' => $row['target_minutes'] ?? null,
                        'repeat_every' => $row['repeat_every'] ?? null,
                        'reminder_minutes' => $row['reminder_minutes'] ?? null,
                        'reminder_text' => $row['reminder_text'] ?? null,
                        'blocks_following' => (bool) ($row['blocks_following'] ?? false),
                        'allows_defect' => (bool) ($row['allows_defect'] ?? false),
                    ]);
                    $item->forceFill([
                        'company_id' => $property->company_id,
                        'property_id' => $property->getKey(),
                        'position' => $position++,
                    ])->save();
                }
            });
        } catch (\Throwable $e) {
            $this->disk()->delete($written);

            throw $e;
        }

        return count($rows);
    }

    /**
     * Stores image bytes as a reference photo after checking that they really are an image.
     */
    private function storeReferencePhoto(Property $property, string $bytes): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! in_array($mime, self::IMAGE_MIMES, true) || strlen($bytes) > (int) config('klarschiff.checklists.max_kb') * 1024) {
            throw ValidationException::withMessages(['file' => __('Ein Foto ist kein JPEG, PNG oder WebP oder ist zu groß.')]);
        }

        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        $path = config('klarschiff.checklists.reference_directory').'/'.$property->getKey().'/'.Str::random(40).'.'.$extension;
        $this->disk()->put($path, $bytes);

        return $path;
    }

    /**
     * Stores a cleaner's photo (result or defect) of a shift on the private disk.
     */
    private function storeShiftPhoto(ShiftChecklistItem $item, UploadedFile $file, string $field = 'photo'): string
    {
        Validator::make([$field => $file], [
            $field => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:'.implode(',', self::IMAGE_MIMES), 'max:'.(int) config('klarschiff.checklists.max_kb')],
        ], [], [$field => __('Foto')])->validate();

        $path = $file->store(config('klarschiff.checklists.photo_directory').'/'.$item->shift_id, $this->diskName());

        if ($path === false) {
            throw ValidationException::withMessages([$field => __('Das Foto konnte nicht gespeichert werden.')]);
        }

        return $path;
    }

    /**
     * A point after an open "zuerst erledigen" point cannot be changed yet.
     */
    private function ensureUnlocked(ShiftChecklistItem $item): void
    {
        $gate = $this->lockedBy($item->shift->checklistItems()->get())[$item->getKey()] ?? null;

        if ($gate !== null) {
            throw ValidationException::withMessages(['locked' => __('Erst „:gate“ erledigen, dann geht es hier weiter.', ['gate' => $gate->title])]);
        }
    }

    private function nextPosition(Property $property): int
    {
        return (int) ChecklistItem::query()->where('property_id', $property->getKey())->max('position') + 1;
    }

    private function authorizeProperty(User $actor, Property $property): void
    {
        if (! $actor->can('update', $property) || ! $actor->can('create', ChecklistItem::class)) {
            throw new AuthorizationException;
        }
    }

    private function authorizeWork(User $cleaner, Shift $shift): void
    {
        if (! $cleaner->can('work', $shift)) {
            throw new AuthorizationException;
        }
    }

    /**
     * Ticks, photos and the report change only until the flat is reported ready.
     */
    private function authorizeChange(User $cleaner, Shift $shift): void
    {
        $this->authorizeWork($cleaner, $shift);

        if ($shift->isCompleted()) {
            throw ValidationException::withMessages(['complete' => __('Die Reinigung ist schon abgeschlossen.')]);
        }

        if ($shift->checklist_started_at === null) {
            throw ValidationException::withMessages(['complete' => __('Öffne zuerst die Checkliste.')]);
        }
    }

    private function diskName(): string
    {
        return (string) config('klarschiff.checklists.disk');
    }

    private function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }
}
