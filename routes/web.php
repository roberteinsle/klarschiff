<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\ShiftController;
use App\Services\Auth\MagicLinkService;
use Illuminate\Support\Facades\Route;

// Public landing page for guests (resources/views/landing.blade.php). Registration is not open yet.
Route::view('/', 'landing')
    ->middleware('throttle:60,1')
    ->name('home');

// Imprint and privacy policy from the operator details (admin → Rechtliches); 404 until filled in.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/impressum', [LegalPageController::class, 'imprint'])->name('legal.imprint');
    Route::get('/datenschutz', [LegalPageController::class, 'privacy'])->name('legal.privacy');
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
});

Route::middleware('auth')->group(function () {
    Route::post('/abmelden', [LoginController::class, 'logout'])->name('logout');
    Route::get('/start', [AccountController::class, 'start'])->name('start');
    Route::get('/app', [AccountController::class, 'cleanerHome'])->name('app.home');
    Route::post('/app/schichten/{shift}/uebernehmen', [ShiftController::class, 'claim'])
        ->whereNumber('shift')
        ->middleware('throttle:shift-claim')
        ->name('app.shifts.claim');
    Route::get('/konto/passkeys', [AccountController::class, 'passkeys'])->name('passkeys.index');
    Route::get('/avatar/{user}', [AvatarController::class, 'show'])->name('avatar.show');

    // Leaves "act as user" (started from the admin user list). Below /admin, outside the panel,
    // because the impersonated user may not have panel access.
    Route::post('/admin/zurueck', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
});
