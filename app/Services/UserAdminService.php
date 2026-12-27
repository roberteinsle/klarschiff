<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates and updates users from the admin area. Role, company, activity flag
 * and the "all properties" assignment are internal fields and only change here,
 * after checking what the acting user may do.
 */
class UserAdminService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): User
    {
        if (! $actor->can('create', User::class)) {
            throw new AuthorizationException;
        }

        $role = $this->resolveRole($actor, $data['role'] ?? null);

        $user = new User(Arr::only($data, ['name', 'email', 'phone', 'avatar_path']));
        $user->forceFill([
            'role' => $role,
            'company_id' => $this->resolveCompanyId($actor, $role, $data['company_id'] ?? null),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'assigned_to_all_properties' => $role === UserRole::Cleaner && (bool) ($data['assigned_to_all_properties'] ?? false),
        ])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        if (! $actor->can('update', $user)) {
            throw new AuthorizationException;
        }

        $user->fill(Arr::only($data, ['name', 'email', 'phone', 'avatar_path']));

        $isSelf = $actor->is($user);

        // Nobody changes their own role, company or activity: no lock-out by accident.
        if (! $isSelf) {
            if ($actor->isSuperAdmin() && array_key_exists('role', $data)) {
                $role = $this->resolveRole($actor, $data['role']);
                $user->forceFill([
                    'role' => $role,
                    'company_id' => $this->resolveCompanyId($actor, $role, $data['company_id'] ?? $user->company_id),
                ]);
            }

            if (array_key_exists('is_active', $data)) {
                $user->forceFill(['is_active' => (bool) $data['is_active']]);

                // Old "stay signed in" cookies must not work again after a later reactivation.
                if (! $user->is_active) {
                    $user->setRememberToken(Str::random(60));
                }
            }
        }

        if (array_key_exists('assigned_to_all_properties', $data)) {
            $user->forceFill([
                'assigned_to_all_properties' => $user->role === UserRole::Cleaner && (bool) $data['assigned_to_all_properties'],
            ]);
        }

        $user->save();

        if ($user->role !== UserRole::Cleaner || $user->assigned_to_all_properties) {
            $user->properties()->detach();
        }

        return $user;
    }

    private function resolveRole(User $actor, mixed $value): UserRole
    {
        $role = $value instanceof UserRole ? $value : UserRole::tryFrom((string) $value);

        if ($role === null || ! in_array($role, UserPolicy::assignableRoles($actor), true)) {
            throw ValidationException::withMessages(['role' => __('Diese Rolle darfst du nicht vergeben.')]);
        }

        return $role;
    }

    private function resolveCompanyId(User $actor, UserRole $role, mixed $companyId): ?int
    {
        if ($role === UserRole::SuperAdmin) {
            return null;
        }

        // Company admins can only create users in their own company.
        if (! $actor->isSuperAdmin()) {
            return $actor->company_id;
        }

        if (blank($companyId)) {
            throw ValidationException::withMessages(['company_id' => __('Bitte wähle eine Firma.')]);
        }

        return (int) $companyId;
    }
}
