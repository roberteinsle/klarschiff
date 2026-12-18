<?php

namespace App\Policies;

use App\Models\ChecklistItem;
use App\Models\User;

class ChecklistItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    /**
     * Admins of the company, and cleaners who work in the property (they see the reference photos).
     */
    public function view(User $user, ChecklistItem $item): bool
    {
        if ($this->update($user, $item)) {
            return true;
        }

        return $user->isCleaner()
            && $user->canLogIn()
            && $user->company_id === $item->company_id
            && $user->workableProperties()->whereKey($item->property_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function update(User $user, ChecklistItem $item): bool
    {
        return $user->isSuperAdmin()
            || ($user->isCompanyAdmin() && $user->company_id === $item->company_id);
    }

    public function delete(User $user, ChecklistItem $item): bool
    {
        return $this->update($user, $item);
    }

    public function deleteAny(User $user): bool
    {
        return $this->create($user);
    }

    public function reorder(User $user): bool
    {
        return $this->create($user);
    }
}
