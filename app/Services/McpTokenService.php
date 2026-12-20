<?php

namespace App\Services;

use App\Models\Company;
use App\Models\McpToken;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Tokens for the MCP server: created and revoked in the admin, checked on
 * every MCP request. The plain token is shown once and never stored.
 */
class McpTokenService
{
    /** Prefix makes leaked tokens easy to recognise (secret scanners, logs). */
    public const PREFIX = 'ksmcp_';

    /** Prefix plus 64 hex characters (32 random bytes). */
    public const PATTERN = '/^ksmcp_[0-9a-f]{64}$/';

    /** last_used_at is written at most this often per token. */
    private const TOUCH_SECONDS = 60;

    /**
     * Creates a token for the actor's company (super admins choose the company).
     *
     * @param  array<string, mixed>  $data  name, company_id (super admins only)
     * @return array{0: McpToken, 1: string} the token and its plain value
     */
    public function create(User $actor, array $data): array
    {
        if (! $actor->can('create', McpToken::class)) {
            throw new AuthorizationException;
        }

        $valid = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'company_id' => ['nullable', 'integer'],
        ], [], [
            'name' => __('Bezeichnung'),
            'company_id' => __('Firma'),
        ])->validate();

        $companyId = $actor->isSuperAdmin() ? ($valid['company_id'] ?? null) : $actor->company_id;

        if (blank($companyId) || ! Company::query()->whereKey($companyId)->exists()) {
            throw ValidationException::withMessages(['company_id' => __('Bitte wähle eine Firma.')]);
        }

        $plain = self::PREFIX.bin2hex(random_bytes(32));

        $token = new McpToken(['name' => trim($valid['name'])]);
        $token->forceFill([
            'company_id' => (int) $companyId,
            'user_id' => $actor->getKey(),
            'token_hash' => self::hash($plain),
        ])->save();

        return [$token, $plain];
    }

    public function revoke(User $actor, McpToken $token): McpToken
    {
        if (! $actor->can('revoke', $token)) {
            throw new AuthorizationException;
        }

        $token->forceFill(['revoked_at' => now()])->save();

        return $token;
    }

    /**
     * The token behind a bearer value, if it may be used right now: not revoked,
     * its company active, and its creator still an active admin of that company
     * (or a super admin). Anything else is null, without a hint why.
     */
    public function resolve(?string $plain): ?McpToken
    {
        // Check the format before any query runs.
        if (! is_string($plain) || preg_match(self::PATTERN, $plain) !== 1) {
            return null;
        }

        $token = McpToken::query()
            ->with(['company', 'user.company'])
            ->where('token_hash', self::hash($plain))
            ->whereNull('revoked_at')
            ->first();

        if ($token === null || ! $token->company->is_active) {
            return null;
        }

        $user = $token->user;

        if (! $user->canLogIn()) {
            return null;
        }

        if (! $user->isSuperAdmin() && ! ($user->isCompanyAdmin() && $user->company_id === $token->company_id)) {
            return null;
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subSeconds(self::TOUCH_SECONDS))) {
            // Query builder: a usage stamp is no business change for the activity log.
            McpToken::query()->whereKey($token->getKey())->update(['last_used_at' => now()]);
        }

        return $token;
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
