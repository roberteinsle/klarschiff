<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use App\Services\ChecklistService;
use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A cleaning shift in one property. Company, property, cleaner and status are
 * internal fields: they change only through App\Services\ShiftService.
 *
 * @property int $id
 * @property int $company_id
 * @property int $property_id
 * @property int|null $cleaner_id
 * @property ShiftStatus $status
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string|null $notes
 * @property Carbon|null $claimed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property Carbon|null $checklist_started_at
 * @property Carbon|null $completed_at
 * @property int|null $completed_by
 * @property string|null $cleaner_report
 * @property-read Company $company
 * @property-read Property $property
 * @property-read User|null $cleaner
 * @property-read User|null $completer
 * @property-read Collection<int, ShiftChecklistItem> $checklistItems
 */
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    /** Times are stored in UTC and always shown in this zone. */
    public const TIMEZONE = 'Europe/Berlin';

    protected $fillable = [
        'notes',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Shift $shift): void {
            app(ChecklistService::class)->deletePhotosAfterCommit([$shift->id]);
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
            'status' => ShiftStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'claimed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'checklist_started_at' => 'datetime',
            'completed_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function cleaner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleaner_id');
    }

    /** @return BelongsTo<User, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * The checklist of this shift, copied from the property when the cleaner starts.
     *
     * @return HasMany<ShiftChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ShiftChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Shifts that have not ended yet.
     *
     * @param  Builder<Shift>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('ends_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->status === ShiftStatus::Open;
    }

    public function isCancelled(): bool
    {
        return $this->status === ShiftStatus::Cancelled;
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function hasEnded(): bool
    {
        return $this->ends_at->isPast();
    }

    public function localStart(): Carbon
    {
        return $this->starts_at->copy()->timezone(self::TIMEZONE);
    }

    public function localEnd(): Carbon
    {
        return $this->ends_at->copy()->timezone(self::TIMEZONE);
    }

    /**
     * "Heute", "Morgen", the weekday within the next 7 days, otherwise the date.
     */
    public function dayLabel(): string
    {
        $start = $this->localStart();
        $today = now(self::TIMEZONE)->startOfDay();
        $days = (int) $today->diffInDays($start->copy()->startOfDay(), false);

        return match (true) {
            $days === 0 => __('Heute'),
            $days === 1 => __('Morgen'),
            $days > 1 && $days < 7 => $start->translatedFormat('l'),
            default => $start->translatedFormat('D, d.m.Y'),
        };
    }

    /** E.g. "10:00–14:00". */
    public function timeLabel(): string
    {
        return $this->localStart()->format('H:i').'–'.$this->localEnd()->format('H:i');
    }
}
