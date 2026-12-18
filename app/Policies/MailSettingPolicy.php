<?php

namespace App\Policies;

use App\Models\MailSetting;
use App\Models\User;

/**
 * Global SMTP (company_id NULL) belongs to super admins only.
 */
class MailSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function view(User $user, MailSetting $setting): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isCompanyAdmin()
            && $setting->company_id !== null
            && $setting->company_id === $user->company_id;
    }

    public function create(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // One setting per company.
        return $user->isCompanyAdmin()
            && ! MailSetting::query()->where('company_id', $user->company_id)->exists();
    }

    public function update(User $user, MailSetting $setting): bool
    {
        return $this->view($user, $setting);
    }

    public function delete(User $user, MailSetting $setting): bool
    {
        return $this->view($user, $setting);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
