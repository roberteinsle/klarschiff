<?php

namespace App\Services\Mail;

use App\Models\Company;
use App\Models\MailSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;

/**
 * Picks the SMTP account for an outgoing mail:
 * company settings → platform-wide settings → mailer from the environment.
 */
class MailerResolver
{
    public function settingFor(?Company $company): ?MailSetting
    {
        if ($company !== null) {
            $setting = MailSetting::query()
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->first();

            if ($setting !== null) {
                return $setting;
            }
        }

        return MailSetting::query()
            ->whereNull('company_id')
            ->where('is_active', true)
            ->first();
    }

    public function mailerFor(?Company $company = null): Mailer
    {
        $setting = $this->settingFor($company);

        if ($setting === null) {
            return Mail::mailer();
        }

        return $this->mailerForSetting($setting);
    }

    /**
     * Mailer for exactly this setting, active or not (used for test mails).
     */
    public function mailerForSetting(MailSetting $setting): Mailer
    {
        $name = 'db_'.($setting->company_id ?? 'global');

        config(["mail.mailers.{$name}" => $this->toConfig($setting)]);

        $manager = Mail::getFacadeRoot();
        if ($manager instanceof MailManager) {
            // Settings may have changed since the mailer was last built.
            $manager->purge($name);
        }

        return Mail::mailer($name);
    }

    /**
     * @return array<string, mixed>
     */
    public function toConfig(MailSetting $setting): array
    {
        return [
            'transport' => 'smtp',
            'scheme' => $setting->encryption === 'ssl' ? 'smtps' : 'smtp',
            // Without this, Symfony falls back to plain text if the server does not offer STARTTLS.
            'require_tls' => $setting->encryption !== null,
            'host' => $setting->host,
            'port' => $setting->port,
            'username' => $setting->username,
            'password' => $setting->password,
            'timeout' => 10,
            'from' => [
                'address' => $setting->from_address,
                'name' => $setting->from_name ?: config('app.name'),
            ],
        ];
    }
}
