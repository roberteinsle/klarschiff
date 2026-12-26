<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Shift;
use App\Models\ShiftChecklistItem;
use App\Services\ChecklistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The cleaner works through the checklist of their shift on the phone.
 */
class ChecklistController extends Controller
{
    public function __construct(private ChecklistService $checklists) {}

    public function show(Request $request, Shift $shift): View
    {
        $this->authorizeWork($request, $shift);

        if (! $shift->isCompleted()) {
            $this->checklists->start($request->user(), $shift);
        }

        $shift->load(['property', 'checklistItems.templateItem']);

        return view('app.checklist', [
            'shift' => $shift,
            'sections' => $shift->checklistItems->groupBy(fn (ShiftChecklistItem $item): string => (string) $item->section),
            'done' => $shift->checklistItems->filter->isChecked()->count(),
            'total' => $shift->checklistItems->count(),
            'missing' => $this->checklists->missing($shift),
            'locked' => $shift->isCompleted() ? [] : $this->checklists->lockedBy($shift->checklistItems),
        ]);
    }

    public function check(Request $request, Shift $shift, ShiftChecklistItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeItem($request, $shift, $item);
        $valid = $request->validate(['checked' => ['required', 'boolean']]);

        return $this->respond($request, $shift, $item, fn () => $this->checklists->check($request->user(), $item, (bool) $valid['checked']));
    }

    public function uploadPhoto(Request $request, Shift $shift, ShiftChecklistItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeItem($request, $shift, $item);
        $request->validate(['photo' => ['required', 'file']]);

        return $this->respond($request, $shift, $item, fn () => $this->checklists->attachPhoto($request->user(), $item, $request->file('photo')));
    }

    public function reportDefect(Request $request, Shift $shift, ShiftChecklistItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeItem($request, $shift, $item);
        $valid = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'file'],
        ]);

        return $this->respond($request, $shift, $item, fn () => $this->checklists->reportDefect($request->user(), $item, $valid['note'], $request->file('photo')));
    }

    public function clearDefect(Request $request, Shift $shift, ShiftChecklistItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeItem($request, $shift, $item);

        return $this->respond($request, $shift, $item, fn () => $this->checklists->clearDefect($request->user(), $item));
    }

    public function report(Request $request, Shift $shift): RedirectResponse
    {
        $this->authorizeWork($request, $shift);
        $valid = $request->validate(['report' => ['nullable', 'string', 'max:5000']]);

        $this->checklists->saveReport($request->user(), $shift, $valid['report'] ?? null);

        return redirect()->route('app.checklist.show', $shift)->with('status', __('Gespeichert.'));
    }

    public function complete(Request $request, Shift $shift): RedirectResponse
    {
        $this->authorizeWork($request, $shift);

        try {
            // The page sends the report along, so text that was typed but not saved is not lost.
            if ($request->has('report')) {
                $valid = $request->validate(['report' => ['nullable', 'string', 'max:5000']]);
                $this->checklists->saveReport($request->user(), $shift, $valid['report'] ?? null);
            }

            $this->checklists->complete($request->user(), $shift);
        } catch (ValidationException $e) {
            return redirect()->route('app.checklist.show', $shift)
                ->with('notice', collect($e->errors())->flatten()->first())
                ->with('incomplete', true);
        }

        return redirect()->route('app.checklist.done', $shift);
    }

    public function done(Request $request, Shift $shift): RedirectResponse|View
    {
        $this->authorizeWork($request, $shift);

        if (! $shift->isCompleted()) {
            return redirect()->route('app.checklist.show', $shift);
        }

        return view('app.checklist-done', ['shift' => $shift->load('property')]);
    }

    /**
     * The cleaner's photo of a point: the cleaner of the shift and the admins of the company.
     */
    public function photo(Request $request, Shift $shift, ShiftChecklistItem $item): StreamedResponse
    {
        abort_unless($item->shift_id === $shift->id, 404);
        abort_unless($request->user()->can('work', $shift) || $request->user()->can('update', $shift), 404);

        return $this->image($item->photo_path);
    }

    /**
     * The photo of a reported defect: same audience as the cleaner's photo.
     */
    public function defectPhoto(Request $request, Shift $shift, ShiftChecklistItem $item): StreamedResponse
    {
        abort_unless($item->shift_id === $shift->id, 404);
        abort_unless($request->user()->can('work', $shift) || $request->user()->can('update', $shift), 404);

        return $this->image($item->defect_photo_path);
    }

    /**
     * Reference photo of a template point: admins of the company and the cleaners of the property.
     */
    public function referencePhoto(ChecklistItem $item): StreamedResponse
    {
        Gate::authorize('view', $item);

        return $this->image($item->reference_photo_path);
    }

    private function image(?string $path): StreamedResponse
    {
        $disk = Storage::disk(config('klarschiff.checklists.disk'));

        abort_if($path === null || ! $disk->exists($path), 404);

        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ChecklistService::IMAGE_MIMES, true), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  \Closure(): mixed  $change
     */
    private function respond(Request $request, Shift $shift, ShiftChecklistItem $item, \Closure $change): RedirectResponse|JsonResponse
    {
        try {
            $change();
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return redirect()->to(route('app.checklist.show', $shift).'#punkt-'.$item->id)
                ->with('notice', collect($e->errors())->flatten()->first());
        }

        if ($request->expectsJson()) {
            $shift->load('checklistItems');

            return response()->json([
                // A "zuerst erledigen" point locks or unlocks the following points: the page reloads.
                'reload' => $item->blocks_following,
                'open' => $this->checklists->missing($shift)->count(),
                'checked' => $item->isChecked(),
                'done' => $shift->checklistItems->filter->isChecked()->count(),
                'total' => $shift->checklistItems->count(),
                'photo_url' => $item->photo_path ? route('app.checklist.photo', [$shift, $item]).'?v='.$item->updated_at?->timestamp : null,
            ]);
        }

        return redirect()->to(route('app.checklist.show', $shift).'#punkt-'.$item->id);
    }

    /**
     * Shifts that are not theirs are none of the cleaner's business: 404, not 403.
     */
    private function authorizeWork(Request $request, Shift $shift): void
    {
        abort_unless($request->user()->can('work', $shift), 404);
    }

    private function authorizeItem(Request $request, Shift $shift, ShiftChecklistItem $item): void
    {
        $this->authorizeWork($request, $shift);
        abort_unless($item->shift_id === $shift->id, 404);
    }
}
