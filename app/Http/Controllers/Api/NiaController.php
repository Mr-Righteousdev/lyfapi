<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NiaActionLog;
use App\Models\NiaConversation;
use App\Models\NiaMessage;
use App\Models\Setting;
use App\Nia\Agent;
use App\Nia\ChangeRecorder;
use App\Nia\NotConnected;
use App\Push\Push;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

/** N-03…N-07: chat, confirm cards, undo, action log and settings. Online only: Nia needs the model anyway. */
class NiaController extends Controller
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        return [
            ...$this->settingsArray(),
            'conversations' => NiaConversation::latest('updated_at')->limit(30)->get(['id', 'title', 'updated_at']),
        ];
    }

    /** @return array<string, mixed> */
    public function show(NiaConversation $conversation): array
    {
        return $this->conversation($conversation);
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'conversation_id' => ['nullable', 'string', 'exists:nia_conversations,id'],
            'content' => ['required', 'string', 'max:4000'],
        ]);

        $conversation = isset($data['conversation_id'])
            ? NiaConversation::whereKey($data['conversation_id'])->firstOrFail()
            : NiaConversation::create();

        return $this->talk($conversation, fn () => app(Agent::class, ['provider' => Agent::provider()])->reply($conversation, $data['content']));
    }

    /** N-04: run (or cancel) a pending action, tell the model, and let it carry on. */
    public function confirm(Request $request, NiaActionLog $log): JsonResponse
    {
        $approve = $request->validate(['approve' => ['required', 'boolean']])['approve'];

        if ($log->status !== 'pending') {
            throw ValidationException::withMessages(['approve' => "That was already {$log->status}."]);
        }

        $result = $approve ? Agent::run($log) : tap(['status' => 'cancelled by the user'], fn () => $log->update(['status' => 'cancelled']));
        NiaMessage::where('action_log_id', $log->id)->update(['content' => json_encode($result)]);

        $conversation = NiaConversation::whereKey($log->conversation_id)->firstOrFail();
        $stillWaiting = NiaActionLog::where('conversation_id', $conversation->id)->where('status', 'pending')->exists();

        return $this->talk($conversation, fn () => $stillWaiting ? null : app(Agent::class, ['provider' => Agent::provider()])->continue($conversation));
    }

    /** N-05 */
    public function undo(NiaActionLog $log): NiaActionLog
    {
        if ($log->status !== 'done' || $log->undo === null) {
            throw ValidationException::withMessages(['log' => 'Only completed actions can be undone.']);
        }

        ChangeRecorder::revert($log->undo);
        $log->update(['status' => 'undone']);
        Push::syncLater();

        return $log;
    }

    /** @return array{actions: mixed} */
    public function log(): array
    {
        return ['actions' => NiaActionLog::latest('id')->limit(100)->get()->makeHidden('undo')];
    }

    /** @return array<string, mixed> */
    public function settings(Request $request): array
    {
        $data = $request->validate([
            'base_url' => ['sometimes', 'nullable', 'url'],
            'api_key' => ['sometimes', 'nullable', 'string', 'max:500'],
            'model' => ['sometimes', 'nullable', 'string', 'max:200'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put("nia.{$key}", $value);
        }

        return $this->settingsArray();
    }

    public function test(): JsonResponse
    {
        try {
            $answer = Agent::provider()->chat([['role' => 'user', 'content' => 'Reply with one short friendly word.']], []);

            return response()->json(['ok' => true, 'reply' => $answer['content']]);
        } catch (NotConnected $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e instanceof RequestException ? "The model said {$e->response->status()}." : $e->getMessage()]);
        }
    }

    public function destroy(NiaConversation $conversation): Response
    {
        $conversation->delete();

        return response()->noContent();
    }

    /** @param callable(): mixed $work */
    private function talk(NiaConversation $conversation, callable $work): JsonResponse
    {
        try {
            $work();
            Push::syncLater(); // Nia may have changed data
        } catch (NotConnected $e) {
            return response()->json(['message' => $e->getMessage(), 'not_connected' => true, ...$this->conversation($conversation)], 409);
        } catch (RequestException $e) {
            report($e);

            return response()->json(['message' => "Couldn't reach the model ({$e->response->status()}).", ...$this->conversation($conversation)], 502);
        }

        return response()->json($this->conversation($conversation->refresh()));
    }

    /** @return array<string, mixed> */
    private function conversation(NiaConversation $conversation): array
    {
        return [
            'conversation' => $conversation->only('id', 'title'),
            'messages' => $conversation->messages()->with('action')->get()->map(fn (NiaMessage $m) => [
                ...$m->only('id', 'role', 'content', 'tool_calls', 'created_at'),
                'action' => $m->action?->only('id', 'action', 'input', 'output', 'status'),
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function settingsArray(): array
    {
        return [
            'enabled' => (bool) Setting::get('nia.enabled', false),
            'base_url' => Setting::get('nia.base_url'),
            'model' => Setting::get('nia.model'),
            'has_key' => Setting::get('nia.api_key') !== null,
            'connected' => Setting::get('nia.enabled', false) && Setting::get('nia.base_url') !== null,
        ];
    }
}
