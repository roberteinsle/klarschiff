<?php

namespace App\Http\Middleware;

use App\Services\Registration\InvitationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Deletes finished invitation requests once a day, after the response of any page.
 * There is no scheduler; the promised deletion must not wait for an admin to sign in.
 */
class PurgeInvitationRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if (Cache::add('invitation-requests-purged', true, now()->addDay())) {
                app(InvitationService::class)->purge();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
