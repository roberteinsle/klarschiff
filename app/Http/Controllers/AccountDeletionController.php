<?php

namespace App\Http\Controllers;

use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * People ask for the deletion of their own account; an admin deletes it.
 */
class AccountDeletionController extends Controller
{
    public function __construct(private AccountDeletionService $deletions) {}

    public function show(Request $request): View
    {
        abort_unless($this->deletions->canRequest($request->user()), 404);

        return view('account.deletion', ['user' => $request->user()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->deletions->canRequest($request->user()), 404);

        $this->deletions->request($request->user());

        return redirect()->route('account.deletion')->with('status', __('Deine Anfrage ist notiert.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($this->deletions->canRequest($request->user()), 404);

        $this->deletions->withdraw($request->user());

        return redirect()->route('account.deletion')->with('status', __('Zurückgenommen. Dein Konto bleibt bestehen.'));
    }
}
