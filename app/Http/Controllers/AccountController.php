<?php

namespace App\Http\Controllers;

use App\Enums\ShiftStatus;
use App\Models\Shift;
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
     * Start page for cleaners: their own upcoming shifts, then open shifts
     * in the properties they work in.
     */
    public function cleanerHome(Request $request): View
    {
        $user = $request->user();

        if (! $user->isCleaner()) {
            return view('app.home', ['user' => $user, 'myShifts' => collect(), 'openShifts' => collect()]);
        }

        $myShifts = $user->shifts()
            ->upcoming()
            ->with('property')
            ->orderBy('starts_at')
            ->limit(50)
            ->get();

        $openShifts = Shift::query()
            ->where('company_id', $user->company_id)
            ->where('status', ShiftStatus::Open->value)
            ->whereIn('property_id', $user->workableProperties()->where('is_active', true)->select('properties.id'))
            ->upcoming()
            ->with('property')
            ->orderBy('starts_at')
            ->limit(50)
            ->get();

        return view('app.home', [
            'user' => $user,
            'myShifts' => $myShifts,
            'openShifts' => $openShifts,
        ]);
    }
}
