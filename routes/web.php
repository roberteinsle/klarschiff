<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvatarController;
use App\Services\Auth\MagicLinkService;
use Illuminate\Support\Facades\Route;

// Public landing page for guests (resources/views/landing.blade.php). Registration is not open yet.
Route::view('/', 'landing')
    ->middleware('throttle:60,1')
    ->name('home');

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
    Route::get('/konto/passkeys', [AccountController::class, 'passkeys'])->name('passkeys.index');
    Route::get('/avatar/{user}', [AvatarController::class, 'show'])->name('avatar.show');
});
