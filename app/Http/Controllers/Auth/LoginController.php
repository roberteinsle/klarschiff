<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\MagicLinkService;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Request $request): View
    {
        $next = SafeRedirect::path($request->query('next'));
        if ($next !== null) {
            $request->session()->put('url.intended', url($next));
        }

        return view('auth.login');
    }

    public function requestLink(Request $request, MagicLinkService $magicLinks): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.email' => __('Das ist keine vollständige E-Mail-Adresse. Sie sieht so aus: erika@example.com'),
        ]);

        $email = MagicLinkService::normalizeEmail($data['email']);
        $ip = $request->ip();

        // Lookup and sending happen after the response: same answer and
        // timing for known and unknown addresses.
        defer(fn () => $magicLinks->send($email, $ip));

        return redirect()->route('login')->with('status', __('Falls die Adresse bei uns bekannt ist, haben wir dir einen Anmeldelink geschickt. Er gilt 15 Minuten.'));
    }

    /**
     * Mail scanners open links in advance, so GET only shows a button.
     */
    public function confirm(string $token): View
    {
        return view('auth.confirm-link', ['token' => $token]);
    }

    public function redeem(Request $request, string $token, MagicLinkService $magicLinks): RedirectResponse
    {
        $user = $magicLinks->redeem($token);

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'login' => __('Der Link ist ungültig oder abgelaufen. Fordere einfach einen neuen an.'),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        if (! $user->passkeys()->exists()) {
            return redirect()->route('passkeys.index', ['willkommen' => 1]);
        }

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
