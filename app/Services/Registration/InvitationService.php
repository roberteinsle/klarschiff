<?php

namespace App\Services\Registration;

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Enums\UserRole;
use App\Mail\InvitationConfirmMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationReceivedMail;
use App\Mail\InvitationRequestedMail;
use App\Models\Company;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\MagicLinkService;
use App\Services\Mail\MailerResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Landlord accounts by invitation: ask → confirm the address → a platform admin decides → a link by e-mail →
 * the invited person creates their company and becomes its admin. Cleaners are then added
 * by the landlord. The token follows the rules for login links (docs/STANDARDS.md): only
 * the SHA-256 hash is stored, single use, redeemed atomically.
 */
class InvitationService
{
    public function __construct(
        private RegistrationSettings $settings,
        private MailerResolver $mailers,
        private MagicLinkService $magicLinks,
        private ActivityLogger $logger,
    ) {}

    public static function validDays(): int
    {
        return (int) config('klarschiff.invitations.valid_days', 7);
    }

    public static function retentionDays(): int
    {
        return (int) config('klarschiff.invitations.retention_days', 30);
    }

    /**
     * Stores a request and mails a link to confirm the address; the platform admins hear of it
     * only after that (confirm()). With open registration the invitation itself is that link.
     * Runs after the response and is silent,
     * so the form never reveals whether an address is known.
     *
     * @param  array<string, mixed>  $data  validated form data
     */
    public function request(array $data, ?string $ip): void
    {
        $mode = $this->settings->mode();

        if ($mode === RegistrationMode::Closed) {
            return;
        }

        $email = User::normalizeEmail((string) $data['email']);

        // Already has an account (or is the admin from ADMIN_EMAIL): a login link is what helps.
        if ($this->hasAccount($email) || $email === User::normalizeEmail((string) config('klarschiff.admin_email'))) {
            $this->magicLinks->send($email, $ip);

            return;
        }

        $request = $this->store($email, $data, $mode === RegistrationMode::Open ? InvitationStatus::Pending : InvitationStatus::Unconfirmed);

        if ($mode === RegistrationMode::Open) {
            $request ??= InvitationRequest::query()->where('email', $email)->where('status', InvitationStatus::Pending)->first();

            if ($request !== null) {
                $this->issue($request);
            }

            return;
        }

        if ($request !== null) {
            $this->askForConfirmation($request);

            return;
        }

        // Already waiting for a decision: say so instead of leaving the person without any mail.
        $waiting = InvitationRequest::query()->where('email', $email)->where('status', InvitationStatus::Pending)->first();

        if ($waiting !== null) {
            $this->thank($waiting);
        }
    }

    /**
     * The request behind a confirmation link: unconfirmed, or confirmed and still waiting, so
     * that opening the link again says so. Null if unknown, expired, decided or replaced.
     */
    public function findConfirmation(string $token): ?InvitationRequest
    {
        if (! $this->isToken($token) || $this->settings->mode() === RegistrationMode::Closed) {
            return null;
        }

        $request = InvitationRequest::query()
            ->where('token_hash', hash('sha256', $token))
            ->where(fn ($q) => $q
                ->where('status', InvitationStatus::Pending)
                ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Unconfirmed)->where('expires_at', '>', now())))
            ->first();

        return $request === null || $this->hasAccount($request->email) ? null : $request;
    }

    /**
     * Confirms the address, then tells the platform admins and thanks the person (both after
     * the response). False if the link is not valid (any more); a second click changes nothing.
     */
    public function confirm(string $token): bool
    {
        $request = $this->findConfirmation($token);

        if ($request === null) {
            return false;
        }

        // Atomic: a double click sends the mails once. The hash stays, see findConfirmation();
        // accept() only takes links of invited requests.
        $updated = InvitationRequest::query()
            ->whereKey($request->getKey())
            ->where('token_hash', $request->token_hash)
            ->where('status', InvitationStatus::Unconfirmed)
            ->where('expires_at', '>', now())
            ->update(['status' => InvitationStatus::Pending, 'confirmed_at' => now(), 'expires_at' => null]);

        if ($updated === 1) {
            $request->refresh();

            defer(function () use ($request): void {
                // Registration was opened in the meantime: nobody has to decide any more.
                if ($this->settings->mode() === RegistrationMode::Open) {
                    $this->issue($request);

                    return;
                }

                $this->notifyAdmins($request);
                $this->thank($request);
            });
        }

        return true;
    }

    /**
     * Sends (or sends again) the invitation. False if the mail could not be sent; the
     * invitation stays and can be sent again.
     */
    public function invite(User $actor, InvitationRequest $request): bool
    {
        $this->authorize($actor, 'invite', $request);

        if ($this->hasAccount($request->email)) {
            throw ValidationException::withMessages(['email' => __('Zu dieser E-Mail-Adresse gibt es schon ein Konto.')]);
        }

        $sent = $this->issue($request);
        $this->logger->log('invited', $request);

        return $sent;
    }

    /**
     * No mail goes out. Can be changed into an invitation until the request is deleted.
     */
    public function decline(User $actor, InvitationRequest $request): void
    {
        $this->authorize($actor, 'decline', $request);

        $request->forceFill([
            'status' => InvitationStatus::Declined,
            'decided_at' => now(),
            'token_hash' => null,
            'expires_at' => null,
        ])->save();

        $this->logger->log('declined', $request);
    }

    public function delete(User $actor, InvitationRequest $request): void
    {
        $this->authorize($actor, 'delete', $request);

        $request->delete();
        $this->logger->log('deleted', $request);
    }

    /**
     * The open invitation for a token, null if unknown, used, withdrawn or expired.
     */
    public function find(string $token): ?InvitationRequest
    {
        if (! $this->isToken($token)) {
            return null;
        }

        $request = InvitationRequest::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('status', InvitationStatus::Invited)
            ->where('expires_at', '>', now())
            ->first();

        // An admin may have created the account by hand in the meantime.
        return $request === null || $this->hasAccount($request->email) ? null : $request;
    }

    /**
     * Creates company and admin account from an invitation. Null if the link is not valid (any more).
     */
    public function accept(string $token, string $companyName): ?User
    {
        $request = $this->find($token);

        if ($request === null) {
            return null;
        }

        try {
            return DB::transaction(function () use ($request, $companyName): ?User {
                // Atomic: a double click cannot create two accounts.
                $updated = InvitationRequest::query()
                    ->whereKey($request->getKey())
                    ->where('token_hash', $request->token_hash)
                    ->where('status', InvitationStatus::Invited)
                    ->where('expires_at', '>', now())
                    ->update([
                        'status' => InvitationStatus::Accepted,
                        'accepted_at' => now(),
                        'token_hash' => null,
                    ]);

                if ($updated !== 1) {
                    return null;
                }

                $company = Company::query()->create([
                    'name' => $companyName,
                    'slug' => $this->uniqueSlug($companyName),
                    'is_active' => true,
                ]);

                $user = new User(['name' => $request->fullName(), 'email' => $request->email, 'phone' => $request->phone]);
                $user->forceFill([
                    'role' => UserRole::CompanyAdmin,
                    'company_id' => $company->id,
                    'is_active' => true,
                    // The link came by mail, so the address is theirs.
                    'email_verified_at' => now(),
                ])->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            // An admin created the same account a moment ago; nothing was kept.
            return null;
        }
    }

    /**
     * Deletes finished requests (declined, accepted, expired) after the retention period and
     * those whose address was never confirmed as soon as their link has expired.
     */
    public function purge(): int
    {
        $before = now()->subDays(self::retentionDays());

        return InvitationRequest::query()
            ->where(fn ($q) => $q->where('status', InvitationStatus::Declined)->where('decided_at', '<=', $before))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Accepted)->where('accepted_at', '<=', $before))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Invited)->where('expires_at', '<=', $before))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Unconfirmed)->where('expires_at', '<=', now()))
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function store(string $email, array $data, InvitationStatus $status): ?InvitationRequest
    {
        $request = new InvitationRequest([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
        ]);
        $request->forceFill(['status' => $status]);

        try {
            // Nested transaction: a violation must not break a surrounding one.
            DB::transaction(function () use ($request, $email): void {
                // Never confirmed: the newest request of an address replaces it.
                InvitationRequest::query()->where('email', $email)->where('status', InvitationStatus::Unconfirmed)->delete();
                $request->save();
            });
        } catch (UniqueConstraintViolationException) {
            // The same address is already waiting for a decision.
            return null;
        }

        return $request;
    }

    private function issue(InvitationRequest $request): bool
    {
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($request, $token): void {
            // Only the newest link of an address works.
            InvitationRequest::query()
                ->where('email', $request->email)
                ->where('status', InvitationStatus::Invited)
                ->whereKeyNot($request->getKey())
                ->delete();

            $request->forceFill([
                'status' => InvitationStatus::Invited,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(self::validDays()),
                'decided_at' => now(),
            ])->save();
        });

        try {
            $this->mailers->mailerFor()
                ->to($request->email)
                // Host only from APP_URL, never from the request (host header poisoning).
                ->send(new InvitationMail($request->first_name, $this->url('/einladung/'.$token), self::validDays()));
        } catch (Throwable $e) {
            // Report without the token or the URL.
            Log::error('Invitation could not be sent.', ['invitation_request_id' => $request->getKey(), 'error' => $e->getMessage()]);

            return false;
        }

        return true;
    }

    private function askForConfirmation(InvitationRequest $request): void
    {
        $token = bin2hex(random_bytes(32));

        $request->forceFill([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::validDays()),
        ])->save();

        try {
            $this->mailers->mailerFor()
                ->to($request->email)
                ->send(new InvitationConfirmMail($request->first_name, $this->url('/einladung/bestaetigen/'.$token), self::validDays()));
        } catch (Throwable $e) {
            // Report without the token or the URL.
            Log::error('Invitation request could not be confirmed by mail.', ['invitation_request_id' => $request->getKey(), 'error' => $e->getMessage()]);
        }
    }

    private function thank(InvitationRequest $request): void
    {
        try {
            $this->mailers->mailerFor()
                ->to($request->email)
                ->send(new InvitationReceivedMail($request->first_name, $this->settings->inviterFullName()));
        } catch (Throwable $e) {
            Log::error('Invitation request could not be acknowledged.', ['invitation_request_id' => $request->getKey(), 'error' => $e->getMessage()]);
        }
    }

    private function notifyAdmins(InvitationRequest $request): void
    {
        $admins = User::query()->where('role', UserRole::SuperAdmin)->where('is_active', true)->get();

        foreach ($admins as $admin) {
            try {
                $this->mailers->mailerFor()
                    ->to($admin->email)
                    ->send(new InvitationRequestedMail($admin->name, $request->fullName(), $this->url('/admin/einladungen')));
            } catch (Throwable $e) {
                // The request itself stays visible in the admin area.
                Log::error('Invitation request could not be mailed.', ['invitation_request_id' => $request->getKey(), 'error' => $e->getMessage()]);
            }
        }
    }

    private function isToken(string $token): bool
    {
        return preg_match('/^'.MagicLinkService::TOKEN_PATTERN.'$/D', $token) === 1;
    }

    private function hasAccount(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }

    private function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    private function uniqueSlug(string $name): string
    {
        $base = trim(Str::limit(Str::slug($name, language: 'de'), 90, ''), '-') ?: 'firma';
        $slug = $base;

        for ($i = 2; Company::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function authorize(User $actor, string $ability, InvitationRequest $request): void
    {
        if (! $actor->can($ability, $request)) {
            throw new AuthorizationException;
        }
    }
}
