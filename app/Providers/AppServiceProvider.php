<?php

namespace App\Providers;

use App\Http\Responses\PasskeyLoginResponse;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\LegalSetting;
use App\Models\MailSetting;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Observers\ActivityObserver;
use App\Services\Auth\MagicLinkService;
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
    }

    public function boot(): void
    {
        foreach ([Company::class, Property::class, User::class, MailSetting::class, LegalSetting::class, Shift::class, ChecklistItem::class] as $model) {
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
            ];
        });

        RateLimiter::for('shift-claim', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        // Ticking checklist points: generous, a cleaner taps a lot in a short time.
        RateLimiter::for('checklist', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('checklist-photo', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('magic-link-redeem', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
