<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    /** Operates the platform, manages all companies and the global SMTP settings. */
    case SuperAdmin = 'super_admin';

    /** Manages one company: its rental properties, cleaners and SMTP settings. */
    case CompanyAdmin = 'company_admin';

    /** Cleans the properties assigned to them. */
    case Cleaner = 'cleaner';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Plattform-Admin'),
            self::CompanyAdmin => __('Firmen-Admin'),
            self::Cleaner => __('Reinigungskraft'),
        };
    }

    public function canAccessAdminPanel(): bool
    {
        return $this !== self::Cleaner;
    }
}
