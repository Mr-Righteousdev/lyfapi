<?php

namespace App\Nia;

/** N-02: whatever model Nia talks to. */
interface ModelProvider
{
    /**
     * @param  list<array<string, mixed>>  $messages  OpenAI-style chat messages
     * @param  list<array{name: string, description: string, parameters: array<string, mixed>}>  $tools
     * @return array{content: string|null, tool_calls: list<array{id: string, name: string, arguments: array<string, mixed>}>}
     */
    public function chat(array $messages, array $tools): array;
}
