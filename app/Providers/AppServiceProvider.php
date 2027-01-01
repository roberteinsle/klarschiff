<?php

namespace App\Providers;

use App\Http\Responses\PasskeyLoginResponse;
use App\Mcp\McpAccess;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\LegalSetting;
use App\Models\MailSetting;
use App\Models\McpToken;
use App\Models\Property;
use App\Models\RegistrationSetting;
use App\Models\Shift;
use App\Models\User;
use App\Observers\ActivityObserver;
use App\Services\Auth\MagicLinkService;
use Filament\Support\View\Components\ModalComponent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);
        $this->app->scoped(McpAccess::class);
    }

    public function boot(): void
    {
        foreach ([Company::class, Property::class, User::class, MailSetting::class, LegalSetting::class, Shift::class, ChecklistItem::class, McpToken::class, RegistrationSetting::class] as $model) {
            $model::observe(ActivityObserver::class);
        }

        Passkeys::authorizeLoginUsing(function (Request $request, PasskeyUser $user, Passkey $passkey): bool {
            if (! $user instanceof User || ! $user->canLogIn()) {
                throw ValidationException::withMessages([
                    'credential' => [__('Dieses Konto ist deaktiviert.')],
                ]);
            }

            return true;
        });

        // A tap next to a dialog must not throw away what was typed. X, Escape and "Abbrechen" still close it.
        ModalComponent::closedByClickingAway(false);

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('magic-link-request', function (Request $request) {
            $email = MagicLinkService::normalizeEmail((string) $request->input('email'));

            return [
                Limit::perMinutes(10, 3)->by('email:'.hash('sha256', $email)),
                Limit::perMinutes(10, 10)->by('ip:'.$request->ip()),
                // Last, so requests rejected above do not use up the daily allowance.
                Limit::perDay((int) config('klarschiff.magic_link.max_per_day'))->by('email-day:'.hash('sha256', $email)),
            ];
        });

        // Every request can mail the admins (or, with open registration, the given address).
        RateLimiter::for('invitation-request', function (Request $request) {
            $input = $request->input('email');
            $email = is_string($input) ? MagicLinkService::normalizeEmail($input) : '';

            return [
                Limit::perMinutes(10, 10)->by('invitation-ip:'.$request->ip()),
                Limit::perDay(5)->by('invitation-email-day:'.hash('sha256', $email)),
                // Last, so requests rejected above do not use up the allowance of the installation.
                Limit::perDay((int) config('klarschiff.invitations.max_per_day'))->by('invitation-day'),
            ];
        });

        RateLimiter::for('shift-claim', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('account-deletion', function (Request $request) {
            return [
                Limit::perMinute(20)->by('account-deletion:'.($request->user()?->getAuthIdentifier() ?: $request->ip())),
                // Every request mails the admins.
                ...($request->isMethod('POST')
                    ? [Limit::perDay(5)->by('account-deletion-day:'.($request->user()?->getAuthIdentifier() ?: $request->ip()))]
                    : []),
            ];
        });

        // Ticking checklist points: generous, a cleaner taps a lot in a short time.
        RateLimiter::for('checklist', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('checklist-photo', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        // MCP: per token (hashed, the plain value never becomes a cache key) and per IP.
        RateLimiter::for('mcp', function (Request $request) {
            return [
                Limit::perMinute(60)->by('mcp-token:'.hash('sha256', (string) $request->bearerToken())),
                Limit::perMinute(120)->by('mcp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('magic-link-redeem', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
