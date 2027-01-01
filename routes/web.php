<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\BlockWhileImpersonating;
use App\Services\Auth\MagicLinkService;
use Illuminate\Support\Facades\Route;

// Public landing page for guests (resources/views/landing.blade.php).
Route::view('/', 'landing')
    ->middleware('throttle:60,1')
    ->name('home');

// Imprint, privacy policy and terms from the operator details (admin → Rechtliches); 404 until
// filled in, the terms until they are published.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/impressum', [LegalPageController::class, 'imprint'])->name('legal.imprint');
    Route::get('/datenschutz', [LegalPageController::class, 'privacy'])->name('legal.privacy');
    Route::get('/nutzungsbedingungen', [LegalPageController::class, 'terms'])->name('legal.terms');
});

// For search engines and AI assistants, built from APP_URL. There must be no static files
// public/robots.txt or public/llms.txt.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
    Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms');
});

Route::middleware('guest')->group(function () {
    Route::get('/anmelden', [LoginController::class, 'show'])->name('login');

    Route::post('/anmelden/link', [LoginController::class, 'requestLink'])
        ->middleware('throttle:magic-link-request')
        ->name('login.link.request');

    // Token format is checked by the route before any query runs; anything else is a 404.
    Route::get('/anmelden/link/{token}', [LoginController::class, 'confirm'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('login.link.show');

    Route::post('/anmelden/link/{token}', [LoginController::class, 'redeem'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('login.link.redeem');

    // Ask for a landlord account; 404 while registration is closed (admin → Einladungen).
    Route::get('/einladung', [InvitationController::class, 'create'])
        ->middleware('throttle:60,1')
        ->name('invitation.create');
    Route::post('/einladung', [InvitationController::class, 'store'])
        ->middleware('throttle:invitation-request')
        ->name('invitation.store');

    Route::get('/einladung/bestaetigen/{token}', [InvitationController::class, 'confirmation'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('invitation.confirm');
    Route::post('/einladung/bestaetigen/{token}', [InvitationController::class, 'confirm'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('invitation.confirm.store');

    Route::get('/einladung/{token}', [InvitationController::class, 'show'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('invitation.show');
    Route::post('/einladung/{token}', [InvitationController::class, 'accept'])
        ->where('token', MagicLinkService::TOKEN_PATTERN)
        ->middleware('throttle:magic-link-redeem')
        ->name('invitation.accept');
});

Route::middleware('auth')->group(function () {
    Route::post('/abmelden', [LoginController::class, 'logout'])->name('logout');
    Route::get('/start', [AccountController::class, 'start'])->name('start');
    Route::get('/app', [AccountController::class, 'cleanerHome'])->name('app.home');
    Route::post('/app/schichten/{shift}/uebernehmen', [ShiftController::class, 'claim'])
        ->whereNumber('shift')
        ->middleware('throttle:shift-claim')
        ->name('app.shifts.claim');

    // Checklist of a shift (cleaner).
    Route::prefix('/app/schichten/{shift}/checkliste')
        ->whereNumber(['shift', 'item'])
        ->middleware('throttle:checklist')
        ->name('app.checklist.')
        ->group(function () {
            Route::get('/', [ChecklistController::class, 'show'])->name('show');
            Route::post('/punkte/{item}', [ChecklistController::class, 'check'])->name('check');
            Route::post('/punkte/{item}/foto', [ChecklistController::class, 'uploadPhoto'])
                ->middleware('throttle:checklist-photo')
                ->name('upload');
            Route::get('/punkte/{item}/foto', [ChecklistController::class, 'photo'])->name('photo');
            Route::post('/punkte/{item}/mangel', [ChecklistController::class, 'reportDefect'])
                ->middleware('throttle:checklist-photo')
                ->name('defect');
            Route::post('/punkte/{item}/mangel/zuruecknehmen', [ChecklistController::class, 'clearDefect'])->name('defect.clear');
            Route::get('/punkte/{item}/mangel-foto', [ChecklistController::class, 'defectPhoto'])->name('defect.photo');
            Route::post('/bemerkung', [ChecklistController::class, 'report'])->name('report');
            Route::post('/fertig', [ChecklistController::class, 'complete'])->name('complete');
            Route::get('/fertig', [ChecklistController::class, 'done'])->name('done');
        });
    Route::get('/checklisten-fotos/{item}', [ChecklistController::class, 'referencePhoto'])
        ->whereNumber('item')
        ->middleware('throttle:checklist')
        ->name('checklist-items.photo');

    Route::get('/konto/passkeys', [AccountController::class, 'passkeys'])->name('passkeys.index');

    // Ask for the deletion of the own account; not while an admin acts as someone else.
    Route::prefix('/konto/loeschen')
        ->middleware([BlockWhileImpersonating::class, 'throttle:account-deletion'])
        ->group(function () {
            Route::get('/', [AccountDeletionController::class, 'show'])->name('account.deletion');
            Route::post('/', [AccountDeletionController::class, 'store'])->name('account.deletion.request');
            Route::delete('/', [AccountDeletionController::class, 'destroy'])->name('account.deletion.withdraw');
        });

    Route::get('/avatar/{user}', [AvatarController::class, 'show'])->name('avatar.show');

    // Leaves "act as user" (started from the admin user list). Below /admin, outside the panel,
    // because the impersonated user may not have panel access.
    Route::post('/admin/zurueck', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
});
