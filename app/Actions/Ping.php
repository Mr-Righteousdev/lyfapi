<?php

namespace App\Actions;

/** Dummy action proving the REST + MCP plumbing. Delete once real Actions exist. */
class Ping extends Action
{
    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:255']];
    }

    public function handle(array $input): mixed
    {
        return ['pong' => $input['message']];
    }

    public function toolDescription(): string
    {
        return 'Echo a message back. Used to check the connection works.';
    }
}
