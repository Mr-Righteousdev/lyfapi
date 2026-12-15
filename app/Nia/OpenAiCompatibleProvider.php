<?php

namespace App\Nia;

use Illuminate\Support\Facades\Http;

/** Any /chat/completions endpoint: a VPS model (vLLM, Ollama, llama.cpp) or a hosted API. */
class OpenAiCompatibleProvider implements ModelProvider
{
    public function __construct(private string $baseUrl, private ?string $apiKey, private string $model) {}

    public function chat(array $messages, array $tools): array
    {
        $response = Http::withToken((string) $this->apiKey)
            ->timeout(120)
            ->post(rtrim($this->baseUrl, '/').'/chat/completions', array_filter([
                'model' => $this->model,
                'messages' => $messages,
                'tools' => array_map(fn (array $tool) => ['type' => 'function', 'function' => $tool], $tools) ?: null,
            ]))
            ->throw()
            ->json('choices.0.message');

        $calls = [];
        foreach ($response['tool_calls'] ?? [] as $call) {
            $arguments = json_decode((string) ($call['function']['arguments'] ?? '') ?: '{}', true);
            $calls[] = [
                'id' => (string) $call['id'],
                'name' => (string) $call['function']['name'],
                'arguments' => is_array($arguments) ? $arguments : [],
            ];
        }

        return ['content' => isset($response['content']) ? (string) $response['content'] : null, 'tool_calls' => $calls];
    }
}
