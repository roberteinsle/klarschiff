<?php

namespace App\Services;

use App\Enums\ShiftStatus;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Plans cleaning shifts and lets cleaners claim open ones. Company, property,
 * cleaner and status of a shift change only here, after the rights check.
 */
class ShiftService
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * @param  array<string, mixed>  $data  property_id, date (Y-m-d), start_time, end_time (H:i), cleaner_id, notes
     */
    public function create(User $actor, array $data): Shift
    {
        if (! $actor->can('create', Shift::class)) {
            throw new AuthorizationException;
        }

        $shift = new Shift;
        $this->apply($actor, $shift, $data);
        $shift->save();

        return $shift;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Shift $shift, array $data): Shift
    {
        if (! $actor->can('update', $shift)) {
            throw new AuthorizationException;
        }

        if ($shift->isCancelled()) {
            throw ValidationException::withMessages([
                'status' => __('Die Schicht ist abgesagt. Hol sie erst zurück, dann kannst du sie ändern.'),
            ]);
        }

        $this->apply($actor, $shift, $data);
        $shift->save();

        return $shift;
    }

    /**
     * Calls a shift off (cancelled booking, no-show). The cleaner stays on
     * record so they can see that their shift was cancelled.
     */
    public function cancel(User $actor, Shift $shift, ?string $reason = null): Shift
    {
        if (! $actor->can('update', $shift)) {
            throw new AuthorizationException;
        }

        Validator::make(['reason' => $reason], ['reason' => ['nullable', 'string', 'max:500']])->validate();

        $shift->forceFill([
            'status' => ShiftStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => filled($reason) ? trim($reason) : null,
        ])->save();

        return $shift;
    }

    /**
     * Brings a cancelled shift back, e.g. when the guest arrives after all.
     */
    public function reopen(User $actor, Shift $shift): Shift
    {
        if (! $actor->can('update', $shift)) {
            throw new AuthorizationException;
        }

        $shift->forceFill([
            'status' => $shift->cleaner_id === null ? ShiftStatus::Open : ShiftStatus::Assigned,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ])->save();

        return $shift;
    }

    /**
     * A cleaner takes an open shift. Atomic, so two cleaners tapping at the
     * same moment cannot both get it. Returns false if it is no longer open.
     */
    public function claim(User $cleaner, Shift $shift): bool
    {
        if (! $cleaner->can('claim', $shift)) {
            throw new AuthorizationException;
        }

        $claimed = Shift::query()
            ->whereKey($shift->getKey())
            ->where('status', ShiftStatus::Open->value)
            ->whereNull('cleaner_id')
            ->where('ends_at', '>', now())
            ->update([
                'cleaner_id' => $cleaner->getKey(),
                'status' => ShiftStatus::Assigned->value,
                'claimed_at' => now(),
            ]) === 1;

        $shift->refresh();

        if ($claimed) {
            $this->logger->log('claimed', $shift, __('Schicht übernommen'));
        }

        return $claimed;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function apply(User $actor, Shift $shift, array $data): void
    {
        $valid = Validator::make($data, [
            'property_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'cleaner_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'property_id' => __('Mietobjekt'),
            'date' => __('Datum'),
            'start_time' => __('Beginn'),
            'end_time' => __('Ende'),
            'cleaner_id' => __('Reinigungskraft'),
            'notes' => __('Hinweise'),
        ])->validate();

        $property = $this->resolveProperty($actor, $shift, (int) $valid['property_id']);

        $startsAt = $this->localTime($valid['date'], $valid['start_time']);
        $endsAt = $this->localTime($valid['date'], $valid['end_time']);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['end_time' => __('Das Ende muss nach dem Beginn liegen.')]);
        }

        $cleaner = $this->resolveCleaner($property, $valid['cleaner_id'] ?? null, $shift);

        // A changed cleaner counts as a new assignment by the admin, not a claim.
        $cleanerChanged = $cleaner?->getKey() !== $shift->cleaner_id;

        $shift->fill(['notes' => filled($valid['notes'] ?? null) ? $valid['notes'] : null]);
        $shift->forceFill([
            'company_id' => $property->company_id,
            'property_id' => $property->getKey(),
            'cleaner_id' => $cleaner?->getKey(),
            'status' => $cleaner === null ? ShiftStatus::Open : ShiftStatus::Assigned,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $endsAt->utc(),
            'claimed_at' => $cleanerChanged ? null : $shift->claimed_at,
        ]);
    }

    private function resolveProperty(User $actor, Shift $shift, int $propertyId): Property
    {
        $property = Property::query()
            ->whereKey($propertyId)
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('company_id', $actor->company_id))
            ->first();

        // Existing shifts may keep an inactive property; new ones need an active one.
        $keepsProperty = $shift->exists && $shift->property_id === $propertyId;

        if ($property === null || (! $property->is_active && ! $keepsProperty)) {
            throw ValidationException::withMessages(['property_id' => __('Bitte wähle ein aktives Mietobjekt.')]);
        }

        if ($shift->exists && $shift->company_id !== $property->company_id) {
            throw ValidationException::withMessages(['property_id' => __('Eine Schicht bleibt bei ihrer Firma.')]);
        }

        return $property;
    }

    private function resolveCleaner(Property $property, mixed $cleanerId, Shift $shift): ?User
    {
        if (blank($cleanerId)) {
            return null;
        }

        $cleaner = $property->cleaners()->whereKey((int) $cleanerId)->where('is_active', true)->first();

        // Keep a cleaner who was already on this shift even if the assignment changed since.
        if ($cleaner === null && $shift->exists && $shift->cleaner_id === (int) $cleanerId && $shift->property_id === $property->getKey()) {
            $cleaner = $shift->cleaner;
        }

        if ($cleaner === null) {
            throw ValidationException::withMessages([
                'cleaner_id' => __('Diese Reinigungskraft ist für das Mietobjekt nicht zuständig.'),
            ]);
        }

        return $cleaner;
    }

    private function localTime(string $date, string $time): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $date.' '.substr($time, 0, 5), Shift::TIMEZONE)
            ?: throw ValidationException::withMessages(['date' => __('Das Datum ist ungültig.')]);
    }
}
