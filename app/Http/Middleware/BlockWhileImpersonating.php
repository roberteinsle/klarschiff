<?php

namespace App\Http\Middleware;

use App\Services\Auth\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an admin acting as someone else from changing that person's passkeys.
 */
class BlockWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->hasSession() && $request->session()->has(ImpersonationService::SESSION_KEY), 403);

        return $next($request);
    }
}
