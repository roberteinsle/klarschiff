<?php

namespace App\Policies;

use App\Models\McpToken;
use App\Models\User;

/**
 * MCP tokens edit checklists without a login, so only admins manage them:
 * company admins for their own company, super admins for every company.
 */
class McpTokenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isCompanyAdmin();
    }

    public function view(User $user, McpToken $token): bool
    {
        return $this->update($user, $token);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, McpToken $token): bool
    {
        return $user->isSuperAdmin()
            || ($user->isCompanyAdmin() && $user->company_id === $token->company_id);
    }

    /** Revoking is the only change after creation. */
    public function revoke(User $user, McpToken $token): bool
    {
        return $this->update($user, $token) && ! $token->isRevoked();
    }

    public function delete(User $user, McpToken $token): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
