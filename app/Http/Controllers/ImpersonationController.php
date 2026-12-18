<?php

namespace App\Http\Controllers;

use App\Services\Auth\ImpersonationService;
use Illuminate\Http\RedirectResponse;

class ImpersonationController extends Controller
{
    public function stop(ImpersonationService $impersonation): RedirectResponse
    {
        if (! $impersonation->isImpersonating()) {
            return redirect()->route('start');
        }

        $admin = $impersonation->stop();

        return $admin === null
            ? redirect()->route('login')
            : redirect()->to(route('filament.admin.resources.benutzer.index'));
    }
}
