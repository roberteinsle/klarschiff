<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes what earlier deletions left behind: personal data of deleted accounts in the
 * activity log, their pictures, and photo files of deleted shifts and checklist points.
 * Only touches records whose owner no longer exists. Safe to run again.
 */
class LeftoverCleaner
{
    public function __construct(private AccountDeletionService $accounts) {}

    /**
     * @return array{accounts: int, shifts: int, reference_photos: int}
     */
    public function run(): array
    {
        $result = ['accounts' => 0, 'shifts' => 0, 'reference_photos' => 0];

        // Without any user the database is new or not the one that belongs to these files.
        if (! User::query()->exists()) {
            return $result;
        }

        return DB::transaction(function () use ($result): array {
            $result['accounts'] = $this->eraseAccounts();
            $result['shifts'] = $this->deleteShiftPhotos();
            $result['reference_photos'] = $this->deleteReferencePhotos();

            if (array_sum($result) > 0) {
                $this->log($result);
            }

            return $result;
        });
    }

    private function eraseAccounts(): int
    {
        $type = (new User)->getMorphClass();

        $ids = ActivityLog::query()
            ->where('subject_type', $type)
            ->whereNotNull('subject_id')
            ->whereNotIn('subject_id', User::query()->select('id'))
            ->distinct()
            ->pluck('subject_id');

        foreach ($ids as $id) {
            $this->accounts->erase((new User)->forceFill(['id' => $id]));
        }

        return $ids->count();
    }

    private function deleteShiftPhotos(): int
    {
        $disk = Storage::disk(config('klarschiff.checklists.disk'));

        $orphans = collect($disk->directories(config('klarschiff.checklists.photo_directory')))
            ->filter(fn (string $directory): bool => ctype_digit(basename($directory)))
            ->reject(fn (string $directory): bool => Shift::query()->whereKey((int) basename($directory))->exists())
            ->values();

        DB::afterCommit(fn () => $orphans->each(fn (string $directory) => $disk->deleteDirectory($directory)));

        return $orphans->count();
    }

    /**
     * Reference photos named in the log of points that are gone, unless a point still uses them.
     */
    private function deleteReferencePhotos(): int
    {
        $disk = Storage::disk(config('klarschiff.checklists.disk'));
        $directory = config('klarschiff.checklists.reference_directory').'/';

        $orphans = ActivityLog::query()
            ->where('subject_type', (new ChecklistItem)->getMorphClass())
            ->whereNotIn('subject_id', ChecklistItem::query()->select('id'))
            ->get()
            ->map(fn (ActivityLog $log): mixed => $log->getAttribute('changes')['reference_photo_path'] ?? null)
            ->filter(fn (mixed $path): bool => is_string($path) && str_starts_with($path, $directory) && ! str_contains($path, '..'))
            ->unique()
            ->reject(fn (string $path): bool => ChecklistItem::query()->where('reference_photo_path', $path)->exists())
            ->filter(fn (string $path): bool => $disk->exists($path))
            ->values();

        DB::afterCommit(fn () => $disk->delete($orphans->all()));

        return $orphans->count();
    }

    /**
     * @param  array{accounts: int, shifts: int, reference_photos: int}  $result
     */
    private function log(array $result): void
    {
        $log = new ActivityLog;
        $log->forceFill([
            'event' => 'cleanup',
            'subject_type' => (new User)->getMorphClass(),
            'description' => __('Reste früherer Löschungen entfernt: :accounts Konten, Fotos von :shifts Schichten, :photos Referenzfotos', [
                'accounts' => $result['accounts'],
                'shifts' => $result['shifts'],
                'photos' => $result['reference_photos'],
            ]),
        ])->save();
    }
}
