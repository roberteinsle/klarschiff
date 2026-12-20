<?php

namespace App\Http\Middleware;

use App\Mcp\McpAccess;
use App\Services\ActivityLogger;
use App\Services\McpTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets MCP requests in only with a valid token in "Authorization: Bearer …".
 * The request then runs as the admin who created the token, limited to the
 * token's company. Changes are logged with the token's name.
 */
class AuthenticateMcpToken
{
    public function __construct(private McpTokenService $tokens, private McpAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->tokens->resolve($request->bearerToken());

        if ($token === null) {
            return response()->json(['error' => 'unauthorized'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $this->access->set($token);
        Auth::setUser($token->user);
        Context::addHidden(ActivityLogger::VIA, 'MCP: '.$token->name);

        return $next($request);
    }
}
