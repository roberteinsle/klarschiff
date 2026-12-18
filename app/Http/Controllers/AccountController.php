<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Sends a logged-in user to the area that fits their role.
     */
    public function start(Request $request): RedirectResponse
    {
        return redirect($request->user()->homeUrl());
    }

    public function passkeys(Request $request): View
    {
        return view('account.passkeys', [
            'user' => $request->user(),
            'passkeys' => $request->user()->passkeys()->latest()->get(),
            'welcome' => $request->boolean('willkommen'),
        ]);
    }

    /**
     * Start page for cleaners. Shifts and checklists follow in the next step.
     */
    public function cleanerHome(Request $request): View
    {
        $user = $request->user();

        return view('app.home', [
            'user' => $user,
            'properties' => $user->isCleaner()
                ? $user->workableProperties()->where('is_active', true)->orderBy('name')->get()
                : collect(),
        ]);
    }
}
