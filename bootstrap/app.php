<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PurgeInvitationRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The container is only reachable through the Coolify proxy (Traefik),
        // optionally behind Cloudflare. Trusting the forwarded headers makes
        // request()->ip() the real visitor, which the rate limits rely on.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('start'));
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            'throttle:web',
            EnsureAccountIsActive::class,
            PurgeInvitationRequests::class,
        ]);
        // Before the auth check: Filament's own would answer 403 instead of signing out.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureAccountIsActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
