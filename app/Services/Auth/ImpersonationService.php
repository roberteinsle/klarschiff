<?php

namespace App\Services\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

/**
 * Lets an admin act as another user for testing, and switch back.
 * The admin's id is kept in the session; both steps go into the activity log.
 */
class ImpersonationService
{
    public const SESSION_KEY = 'impersonator_id';

    public function canImpersonate(User $actor, User $target): bool
    {
        return ! $this->isImpersonating() && $this->mayActAs($actor, $target);
    }

    /**
     * Platform admins may act as anyone but other platform admins; company admins
     * only as cleaners of their own company. Both need active accounts.
     */
    private function mayActAs(User $actor, User $target): bool
    {
        if ($actor->is($target) || ! $actor->canLogIn() || ! $target->canLogIn() || $target->isSuperAdmin()) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->isCompanyAdmin()
            && $target->isCleaner()
            && $actor->company_id !== null
            && $actor->company_id === $target->company_id;
    }

    public function start(User $actor, User $target): void
    {
        if (! $this->canImpersonate($actor, $target)) {
            throw new AuthorizationException;
        }

        $this->log($actor, $target, 'impersonation_started', __('Als :name angemeldet', ['name' => $target->name]));

        Auth::guard('web')->login($target);
        session()->regenerate();
        session()->put(self::SESSION_KEY, $actor->getKey());
    }

    public function stop(): ?User
    {
        $impersonatorId = session()->pull(self::SESSION_KEY);
        $impersonator = $impersonatorId === null ? null : User::query()->find($impersonatorId);
        $target = Auth::guard('web')->user();

        if (! $impersonator instanceof User || ! $target instanceof User || ! $this->mayActAs($impersonator, $target)) {
            Auth::guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();

            return null;
        }

        Auth::guard('web')->login($impersonator);
        session()->regenerate();

        $this->log($impersonator, $target, 'impersonation_stopped', __('Zurück aus dem Konto von :name', ['name' => $target->name]));

        return $impersonator;
    }

    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    private function log(User $actor, User $target, string $event, string $description): void
    {
        $log = new ActivityLog;
        $log->forceFill([
            'user_id' => $actor->getKey(),
            'company_id' => $target->company_id,
            'event' => $event,
            'subject_type' => $target->getMorphClass(),
            'subject_id' => $target->getKey(),
            'description' => $description,
            'changes' => null,
            'ip_address' => request()->ip(),
        ])->save();
    }
}
