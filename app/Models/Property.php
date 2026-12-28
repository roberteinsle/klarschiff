<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\ChecklistService;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A rental property (holiday flat) that gets cleaned.
 */
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'street',
        'postal_code',
        'city',
        'notes',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Property $property): void {
            app(ChecklistService::class)->deletePhotosAfterCommit(
                $property->shifts()->pluck('id'),
                $property->checklistItems()->pluck('reference_photo_path'),
            );
        });
    }

    /** All or nothing, and photo files only go once the rows are gone. */
    public function delete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::delete());
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Address on one line, null without street and city. */
    public function addressLine(): ?string
    {
        if (blank($this->street) && blank($this->city)) {
            return null;
        }

        return collect([$this->street, trim($this->postal_code.' '.$this->city)])->filter()->join(', ');
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The checklist template in working order.
     *
     * @return HasMany<ChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Shift, $this> */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    /**
     * Cleaners assigned to this property individually. Cleaners with
     * "assigned_to_all_properties" are not listed here; use cleaners().
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignedCleaners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->where('users.role', UserRole::Cleaner->value)
            ->withTimestamps();
    }

    /**
     * All cleaners who may work in this property: individually assigned ones
     * plus those assigned to every property of the company.
     *
     * @return Builder<User>
     */
    public function cleaners(): Builder
    {
        return User::query()
            ->where('company_id', $this->company_id)
            ->where('role', UserRole::Cleaner->value)
            ->where(function (Builder $query): void {
                $query->where('assigned_to_all_properties', true)
                    ->orWhereHas('properties', fn (Builder $q) => $q->whereKey($this->getKey()));
            });
    }

    /**
     * Adds "cleaners_count": active cleaners who may work in the property,
     * counted like cleaners() (individually assigned plus those assigned to
     * every property of the company).
     *
     * @template TQuery of Builder<covariant Model>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function addCleanersCount(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('properties.*');
        }

        return $query->selectSub(
            User::query()
                ->selectRaw('count(*)')
                ->whereColumn('users.company_id', 'properties.company_id')
                ->where('users.role', UserRole::Cleaner->value)
                ->where('users.is_active', true)
                ->where(function (Builder $q): void {
                    $q->where('users.assigned_to_all_properties', true)
                        ->orWhereExists(fn ($pivot) => $pivot
                            ->selectRaw('1')
                            ->from('property_user')
                            ->whereColumn('property_user.user_id', 'users.id')
                            ->whereColumn('property_user.property_id', 'properties.id'));
                }),
            'cleaners_count',
        );
    }
}
