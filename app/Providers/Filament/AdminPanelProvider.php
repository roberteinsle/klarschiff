<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\ManageLegal;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Support\InitialsAvatarProvider;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Admin area for platform admins and company admins. Everything admin-only
 * lives below /admin so Cloudflare Access can protect exactly this prefix.
 * Login happens outside the panel at /anmelden (passkey or e-mail link).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Klarschiff')
            ->brandLogo(fn (): Htmlable => new HtmlString(view('filament.brand-logo')->render()))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.svg'))
            // Home screen icon and manifest; without them iOS shows a letter of the page title.
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): string => view('partials.app-icons')->render())
            ->maxContentWidth(Width::Full)
            ->renderHook(PanelsRenderHook::BODY_START, fn (): string => Blade::render('<x-impersonation-banner />'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('filament.brand-styles')->render())
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => view('filament.date-picker-styles')->render())
            ->renderHook(PanelsRenderHook::FOOTER, fn (): string => view('filament.legal-links')->render())
            ->colors([
                // Navy from docs/design.md on the shades Filament uses for buttons and links.
                'primary' => array_replace(Color::hex('#102c40'), [
                    500 => '#2d4557',
                    600 => '#102c40',
                    700 => '#0c2130',
                ]),
                // Lime marks what is settled, as in the cleaner app: a taken shift, an active record.
                // brand-styles.blade.php paints the badges like the app (lime fill, navy text and ring).
                'success' => array_replace(Color::hex('#dbff00'), [
                    50 => '#f6ffbf',
                    400 => '#dbff00',
                ]),
                // A finished checklist: navy badge with lime text, like "Bereit" in the app.
                'ready' => array_replace(Color::hex('#102c40'), [
                    600 => '#102c40',
                ]),
            ])
            ->profile(EditProfile::class, isSimple: false)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->userMenuItems([
                Action::make('passkeys')
                    ->label(__('Passkeys'))
                    ->icon('heroicon-o-finger-print')
                    ->url(fn (): string => route('passkeys.index')),
                Action::make('deleteAccount')
                    ->label(__('Konto löschen'))
                    ->icon('heroicon-o-user-minus')
                    ->url(fn (): string => route('account.deletion'))
                    ->visible(fn (): bool => ($user = auth()->user()) instanceof User && app(AccountDeletionService::class)->canRequest($user)),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->pages([
                Dashboard::class,
                ManageLegal::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                EnsureAccountIsActive::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                'throttle:web',
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
