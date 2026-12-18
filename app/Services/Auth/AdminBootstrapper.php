<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Creates the first platform admin from ADMIN_EMAIL. Never hard-coded.
 */
class AdminBootstrapper
{
    public function ensureFor(string $email): void
    {
        $adminEmail = mb_strtolower(trim((string) config('klarschiff.admin_email')));

        if ($adminEmail === '' || $adminEmail !== $email) {
            return;
        }

        if (User::query()->where('email', $adminEmail)->exists()) {
            return;
        }

        $user = new User(['name' => 'Administrator', 'email' => $adminEmail]);
        $user->forceFill([
            'role' => UserRole::SuperAdmin,
            'company_id' => null,
            'is_active' => true,
        ])->save();
    }
}
