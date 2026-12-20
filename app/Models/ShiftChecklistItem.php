<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A checklist point as it was when the cleaner started the shift. Changes
 * only through App\Services\ChecklistService.
 *
 * @property int $id
 * @property int $shift_id
 * @property int $company_id
 * @property int|null $checklist_item_id
 * @property string|null $section
 * @property string $title
 * @property string|null $hint
 * @property bool $requires_photo
 * @property int|null $target_minutes
 * @property int|null $repeat_every
 * @property int|null $reminder_minutes
 * @property string|null $reminder_text
 * @property bool $blocks_following
 * @property bool $allows_defect
 * @property int $position
 * @property Carbon|null $checked_at
 * @property int|null $checked_by
 * @property string|null $photo_path
 * @property string|null $defect_note
 * @property string|null $defect_photo_path
 * @property Carbon|null $defect_reported_at
 * @property-read Shift $shift
 * @property-read ChecklistItem|null $templateItem
 * @property-read User|null $checker
 */
class ShiftChecklistItem extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'requires_photo' => 'boolean',
            'target_minutes' => 'integer',
            'repeat_every' => 'integer',
            'reminder_minutes' => 'integer',
            'blocks_following' => 'boolean',
            'allows_defect' => 'boolean',
            'defect_reported_at' => 'datetime',
            'position' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * When the reminder of this point is due: the time it was ticked plus the
     * reminder minutes. Null while the point is open or has no reminder.
     */
    public function reminderDueAt(): ?Carbon
    {
        if ($this->reminder_minutes === null || $this->checked_at === null) {
            return null;
        }

        return $this->checked_at->copy()->addMinutes($this->reminder_minutes);
    }

    /** What the reminder says; falls back to the point itself. */
    public function reminderLabel(): string
    {
        return $this->reminder_text ?? __('Erinnerung: :title', ['title' => $this->title]);
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** @return BelongsTo<ChecklistItem, $this> */
    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function isChecked(): bool
    {
        return $this->checked_at !== null;
    }

    public function hasDefect(): bool
    {
        return $this->defect_reported_at !== null;
    }

    /**
     * Done for "Wohnung ist bereit": ticked with the required photo, or a defect reported instead.
     */
    public function isDone(): bool
    {
        return $this->hasDefect() || ($this->isChecked() && (! $this->requires_photo || $this->photo_path !== null));
    }

    public function hasReferencePhoto(): bool
    {
        return $this->templateItem?->reference_photo_path !== null;
    }
}
