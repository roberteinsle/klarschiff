<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Super admins manage everyone. Company admins see the users of their own
 * company and manage its cleaners. Nobody can delete themselves.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function view(User $user, User $model): bool
    {
        if ($user->is($model) || $user->isSuperAdmin()) {
            return true;
        }

        return $user->isCompanyAdmin() && $user->company_id === $model->company_id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function update(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isCompanyAdmin() && $user->company_id === $model->company_id) {
            return $model->isCleaner() || $user->is($model);
        }

        return false;
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        return $this->update($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Which roles this user may hand out.
     *
     * @return list<UserRole>
     */
    public static function assignableRoles(User $user): array
    {
        return match (true) {
            $user->isSuperAdmin() => UserRole::cases(),
            $user->isCompanyAdmin() => [UserRole::Cleaner],
            default => [],
        };
    }
}
