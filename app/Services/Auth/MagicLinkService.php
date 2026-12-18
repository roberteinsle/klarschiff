<?php

namespace App\Services\Auth;

use App\Mail\MagicLinkMail;
use App\Models\MagicLoginToken;
use App\Models\User;
use App\Services\Mail\MailerResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Passwordless login by e-mail link.
 *
 * - token: 32 random bytes as 64 hex chars, only its SHA-256 hash is stored
 * - valid for config('klarschiff.magic_link.ttl') minutes, single use, redeemed atomically
 * - a new request invalidates older open links; a successful login removes all others
 */
class MagicLinkService
{
    public const TOKEN_PATTERN = '[0-9a-f]{64}';

    public function __construct(
        private MailerResolver $mailers,
        private AdminBootstrapper $adminBootstrapper,
    ) {}

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Sends a login link if an active account exists. Silent otherwise, so the
     * caller can always show the same answer.
     */
    public function send(string $email, ?string $ip): void
    {
        $email = self::normalizeEmail($email);

        $this->adminBootstrapper->ensureFor($email);

        $user = User::query()->with('company')->where('email', $email)->first();

        if ($user === null || ! $user->canLogIn()) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $minutes = (int) config('klarschiff.magic_link.ttl', 15);

        DB::transaction(function () use ($user, $token, $minutes, $ip): void {
            $user->magicLoginTokens()->whereNull('used_at')->delete();
            // Housekeeping without a scheduler: drop expired links of all users.
            MagicLoginToken::query()->where('expires_at', '<', now()->subDay())->delete();

            $record = new MagicLoginToken;
            $record->forceFill([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes($minutes),
                'requested_ip' => $ip,
            ])->save();
        });

        // Host only from APP_URL, never from the request (host header poisoning).
        $url = rtrim((string) config('app.url'), '/').'/anmelden/link/'.$token;

        try {
            $this->mailers->mailerFor($user->company)
                ->to($user->email)
                ->send(new MagicLinkMail($user->name, $url, $minutes));
        } catch (Throwable $e) {
            // Report without the token or the URL.
            Log::error('Login link could not be sent.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Redeems a token. Returns the user on success, null otherwise.
     */
    public function redeem(string $token): ?User
    {
        if (preg_match('/^'.self::TOKEN_PATTERN.'$/D', $token) !== 1) {
            return null;
        }

        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash): ?User {
            // Atomic: a double click cannot log in twice.
            $updated = MagicLoginToken::query()
                ->where('token_hash', $hash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);

            if ($updated !== 1) {
                return null;
            }

            $record = MagicLoginToken::query()->where('token_hash', $hash)->first();
            $user = $record?->user()->with('company')->first();

            if ($user === null || ! $user->canLogIn()) {
                return null;
            }

            MagicLoginToken::query()
                ->where('user_id', $user->id)
                ->where('token_hash', '!=', $hash)
                ->delete();

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        });
    }
}
