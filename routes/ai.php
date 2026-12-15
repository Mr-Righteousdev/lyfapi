<?php

use App\Mcp\Servers\LifeServer;
use Laravel\Mcp\Facades\Mcp;

// Local stdio server for the MCP inspector / Claude Code: php artisan mcp:inspector lifeos
Mcp::local('lifeos', LifeServer::class);

// N-09: the same tools over HTTP for external agents (Claude Desktop/Code, a VPS agent). Bearer = a Sanctum token.
Mcp::web('/mcp', LifeServer::class)->middleware(['auth:sanctum', 'throttle:120,1']);
