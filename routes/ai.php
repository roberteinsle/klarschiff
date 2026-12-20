<?php

use App\Http\Middleware\AuthenticateMcpToken;
use App\Mcp\Servers\KlarschiffServer;
use Laravel\Mcp\Facades\Mcp;

// MCP server for Claude (handbuch/MCP.md). Outside /admin on purpose: AI clients
// cannot pass Cloudflare Access, so the bearer token (admin → MCP-Zugänge) is the gate.
// Loaded by laravel/mcp without the web middleware group (no session, no CSRF).
Mcp::web('/mcp', KlarschiffServer::class)
    ->middleware(['throttle:mcp', AuthenticateMcpToken::class])
    ->name('mcp');
