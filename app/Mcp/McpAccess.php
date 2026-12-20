<?php

namespace App\Mcp;

use App\Models\McpToken;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;

/**
 * The MCP token of the current request, set by AuthenticateMcpToken.
 * Every tool reads company and actor from here, never from its arguments.
 */
class McpAccess
{
    private ?McpToken $token = null;

    public function set(McpToken $token): void
    {
        $this->token = $token;
    }

    public function token(): McpToken
    {
        return $this->token ?? throw new AuthenticationException;
    }

    public function companyId(): int
    {
        return $this->token()->company_id;
    }

    /** The admin who created the token; services check rights for them. */
    public function actor(): User
    {
        return $this->token()->user;
    }
}
