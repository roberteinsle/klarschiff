<?php

namespace App\Models;

use Database\Factories\ChecklistItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One point of a property's checklist template. Company and property are
 * internal fields: they change only through App\Services\ChecklistService.
 *
 * @property int $id
 * @property int $company_id
 * @property int $property_id
 * @property string|null $section
 * @property string $title
 * @property string|null $hint
 * @property string|null $reference_photo_path
 * @property bool $requires_photo
 * @property int|null $target_minutes
 * @property int|null $repeat_every
 * @property int|null $reminder_minutes
 * @property string|null $reminder_text
 * @property bool $blocks_following
 * @property bool $allows_defect
 * @property int $position
 * @property Carbon|null $created_at
 * @property-read Property $property
 */
class ChecklistItem extends Model
{
    /** @use HasFactory<ChecklistItemFactory> */
    use HasFactory;

    protected $fillable = [
        'section',
        'title',
        'hint',
        'reference_photo_path',
        'requires_photo',
        'target_minutes',
        'repeat_every',
        'reminder_minutes',
        'reminder_text',
        'blocks_following',
        'allows_defect',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'requires_photo' => 'boolean',
            'target_minutes' => 'integer',
            'repeat_every' => 'integer',
            'reminder_minutes' => 'integer',
            'blocks_following' => 'boolean',
            'allows_defect' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * Whether the point belongs to the given cleaning of the property (1 = first).
     * Points without interval belong to every cleaning.
     */
    public function isDueInCleaning(int $number): bool
    {
        return $this->repeat_every === null || $this->repeat_every < 2 || $number % $this->repeat_every === 0;
    }

    /**
     * Whether one of the rarely used settings (interval, order, reminder) is set.
     */
    public function hasAdvancedSettings(): bool
    {
        return $this->repeat_every !== null || $this->reminder_minutes !== null || filled($this->reminder_text) || $this->blocks_following;
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
