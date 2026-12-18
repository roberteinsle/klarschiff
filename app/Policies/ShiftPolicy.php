<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function view(User $user, Shift $shift): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isCompanyAdmin()) {
            return $user->company_id === $shift->company_id;
        }

        if ($shift->cleaner_id === $user->id) {
            return true;
        }

        return $shift->isOpen() && $this->claim($user, $shift);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function update(User $user, Shift $shift): bool
    {
        return $user->isSuperAdmin()
            || ($user->isCompanyAdmin() && $user->company_id === $shift->company_id);
    }

    public function delete(User $user, Shift $shift): bool
    {
        return $this->update($user, $shift);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Whether the user may take this shift at all: an active cleaner of the
     * company who works in the (active) property. Whether the shift is still
     * open is checked atomically by ShiftService::claim().
     */
    public function claim(User $user, Shift $shift): bool
    {
        return $user->isCleaner()
            && $user->canLogIn()
            && $user->company_id === $shift->company_id
            && $user->workableProperties()->where('is_active', true)->whereKey($shift->property_id)->exists();
    }

    /**
     * Whether the user may work through the checklist of this shift: only the
     * assigned cleaner, while they can log in and the shift is not cancelled.
     * A completed shift stays visible but no longer changes (see ChecklistService).
     */
    public function work(User $user, Shift $shift): bool
    {
        return $user->isCleaner()
            && $user->canLogIn()
            && $shift->cleaner_id === $user->id
            && $user->company_id === $shift->company_id
            && ! $shift->isCancelled();
    }
}
