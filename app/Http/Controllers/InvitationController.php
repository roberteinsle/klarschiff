<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Services\Registration\InvitationService;
use App\Services\Registration\RegistrationSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Asking for an invitation (/einladung), confirming the address and creating the account with the link from the mail.
 */
class InvitationController extends Controller
{
    /** Letters, spaces, dot, hyphen, apostrophe: the name ends up in e-mails. */
    private const string NAME_PATTERN = "/^[\pL\pM .'’-]+$/u";

    public function __construct(
        private RegistrationSettings $settings,
        private InvitationService $invitations,
    ) {}

    public function create(): View
    {
        $this->abortIfClosed();

        return view('invitation.request', [
            'open' => $this->settings->mode() === RegistrationMode::Open,
            'question' => $this->settings->question(),
            'sent' => (bool) session('invitation_requested'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->abortIfClosed();

        $needsMessage = $this->settings->mode() === RegistrationMode::Invite;

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            'last_name' => ['required', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[\d\s+()\/.\-–]*\d[\d\s+()\/.\-–]*$/u'],
            'message' => $needsMessage ? ['required', 'string', 'max:1000'] : ['exclude'],
        ], [
            'first_name.required' => __('Trag bitte deinen Vornamen ein.'),
            'first_name.regex' => __('Der Vorname darf nur Buchstaben, Leerzeichen, Punkt, Bindestrich und Apostroph enthalten.'),
            'last_name.required' => __('Trag bitte deinen Nachnamen ein.'),
            'last_name.regex' => __('Der Nachname darf nur Buchstaben, Leerzeichen, Punkt, Bindestrich und Apostroph enthalten.'),
            'email.required' => __('Trag bitte deine E-Mail-Adresse ein. Dorthin geht der Link.'),
            'email.email' => __('Die E-Mail-Adresse ist nicht vollständig. Sie sieht so aus: erika@example.com'),
            'phone.regex' => __('Die Telefonnummer darf nur Ziffern und Zeichen wie +, / oder - enthalten.'),
            'message.required' => __('Schreib bitte kurz etwas dazu. Ein Satz reicht.'),
            'message.max' => __('Der Text ist zu lang. Es passen höchstens 1000 Zeichen hinein.'),
        ]);

        // Hidden field that only bots fill in: same answer, nothing stored.
        if (blank($request->input('website'))) {
            $ip = $request->ip();

            // After the response: same answer and timing for known and unknown addresses.
            defer(fn () => $this->invitations->request($data, $ip));
        }

        return redirect()->route('invitation.create')->with('invitation_requested', true);
    }

    /**
     * Link from the confirmation mail. Only the button confirms, see show().
     */
    public function confirmation(string $token): View|Response
    {
        $invitation = $this->invitations->findConfirmation($token);

        return $invitation === null ? $this->invalid(confirmation: true) : view('auth.invitation-confirm', [
            'token' => $token,
            'invitation' => $invitation,
            'confirmed' => $invitation->status !== InvitationStatus::Unconfirmed,
            'inviterName' => $this->settings->inviterFullName(),
        ]);
    }

    public function confirm(string $token): RedirectResponse|Response
    {
        return $this->invitations->confirm($token)
            ? redirect()->route('invitation.confirm', ['token' => $token])
            : $this->invalid(confirmation: true);
    }

    /**
     * Mail scanners open links in advance, so GET only shows the form.
     */
    public function show(string $token): View|Response
    {
        $invitation = $this->invitations->find($token);

        return $invitation === null
            ? $this->invalid()
            : view('auth.invitation', ['token' => $token, 'invitation' => $invitation]);
    }

    public function accept(Request $request, string $token): RedirectResponse|Response
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
        ], [
            'company_name.required' => __('Trag bitte einen Namen ein, zum Beispiel deinen eigenen.'),
        ]);

        $user = $this->invitations->accept($token, $data['company_name']);

        if ($user === null) {
            return $this->invalid();
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->route('passkeys.index', ['willkommen' => 1]);
    }

    private function invalid(bool $confirmation = false): Response
    {
        return response()->view('auth.invitation-invalid', [
            'confirmation' => $confirmation,
            'canRequest' => $this->settings->mode() !== RegistrationMode::Closed,
        ], 410);
    }

    private function abortIfClosed(): void
    {
        abort_if($this->settings->mode() === RegistrationMode::Closed, 404);
    }
}
