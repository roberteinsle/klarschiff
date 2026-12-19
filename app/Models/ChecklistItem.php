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
        'position',
    ];

    protected function casts(): array
    {
        return [
            'requires_photo' => 'boolean',
            'target_minutes' => 'integer',
            'position' => 'integer',
        ];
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
