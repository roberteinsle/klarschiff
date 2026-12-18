<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function view(User $user, Property $property): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isCompanyAdmin()) {
            return $user->company_id === $property->company_id;
        }

        return $user->workableProperties()->whereKey($property->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function update(User $user, Property $property): bool
    {
        return $user->isSuperAdmin()
            || ($user->isCompanyAdmin() && $user->company_id === $property->company_id);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
