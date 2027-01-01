<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks on every request that the signed-in account may still log in, so
 * switching off a user or a company takes effect right away.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ($user->canLogIn() && $this->impersonatorIsActive($request))) {
            return $next($request);
        }

        // logout() also renews the remember token, so "stay signed in" cookies stop working.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Dieses Konto ist deaktiviert.')], 401);
        }

        return redirect()->route('login')->withErrors([
            'login' => __('Dieses Konto ist deaktiviert.'),
        ]);
    }

    /**
     * An admin acting as someone else must be active, too.
     */
    private function impersonatorIsActive(Request $request): bool
    {
        $id = $request->session()->get(ImpersonationService::SESSION_KEY);

        return $id === null || User::query()->with('company')->find($id)?->canLogIn() === true;
    }
}
