<?php

namespace App\Services\Registration;

use App\Enums\RegistrationMode;
use App\Models\RegistrationSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Whether people can ask for an account, set by the platform admin (admin → Einladungen).
 * Without a saved setting an invitation is needed.
 */
class RegistrationSettings
{
    public function mode(): RegistrationMode
    {
        return $this->setting()->mode ?? RegistrationMode::Invite;
    }

    /**
     * First name used in "Woher kennst du …?"; never part of the repository.
     */
    public function inviterName(): ?string
    {
        return $this->setting()?->inviter_name;
    }

    public function inviterLastName(): ?string
    {
        return $this->setting()?->inviter_last_name;
    }

    /**
     * Who decides about a request, as named to the person who asked.
     */
    public function inviterFullName(): ?string
    {
        $setting = $this->setting();

        return trim($setting?->inviter_name.' '.$setting?->inviter_last_name) ?: null;
    }

    public function question(): string
    {
        $name = $this->inviterName();

        return $name === null ? __('Woher kennen wir uns?') : __('Woher kennst du :name?', ['name' => $name]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(User $actor, array $input): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException;
        }

        $data = Validator::make($input, [
            'mode' => ['required', Rule::enum(RegistrationMode::class)],
            'inviter_name' => ['nullable', 'string', 'max:60'],
            'inviter_last_name' => ['nullable', 'string', 'max:60'],
        ])->validate();

        $setting = $this->setting() ?? new RegistrationSetting;
        $setting->fill([
            'mode' => $data['mode'],
            'inviter_name' => filled($data['inviter_name'] ?? null) ? trim($data['inviter_name']) : null,
            'inviter_last_name' => filled($data['inviter_last_name'] ?? null) ? trim($data['inviter_last_name']) : null,
        ])->save();
    }

    private function setting(): ?RegistrationSetting
    {
        return RegistrationSetting::query()->oldest('id')->first();
    }
}
