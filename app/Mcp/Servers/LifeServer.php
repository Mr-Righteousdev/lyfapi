<?php

namespace App\Mcp\Servers;

use App\Actions\Action;
use App\Mcp\Tools\ActionTool;
use Laravel\Mcp\Server;

/** Every Action in app/Actions is exposed as a tool automatically. */
class LifeServer extends Server
{
    protected function boot(): void
    {
        $this->name = config('lifeos.app_name');
        $this->instructions = 'Tools for '.config('lifeos.assistant_name').', a personal life assistant. Money is integer '.config('lifeos.currency').'.';
        $this->tools = array_values(array_map(fn (string $class) => new ActionTool(app($class)), Action::all()));
    }
}
