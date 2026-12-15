<?php

namespace App\Nia;

use App\Actions\Action;
use App\Actions\PracticeStats;
use App\Mcp\Tools\ActionTool;
use App\Models\NiaActionLog;
use App\Models\NiaConversation;
use App\Models\NiaMessage;
use App\Models\RecurringBill;
use App\Models\Setting;
use App\Models\Task;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * N-03: the agent loop. Sends the conversation plus every Action as a tool; runs tool calls through the Actions
 * (logged, undoable); edit/delete/money-moving Actions become confirm cards instead of running (N-04).
 */
class Agent
{
    private const MAX_STEPS = 8;

    public function __construct(private ModelProvider $provider) {}

    public static function provider(): ModelProvider
    {
        $url = Setting::get('nia.base_url');

        return Setting::get('nia.enabled', false) && $url
            ? new OpenAiCompatibleProvider($url, Setting::get('nia.api_key'), (string) Setting::get('nia.model', ''))
            : new NullProvider;
    }

    public function reply(NiaConversation $conversation, string $text): void
    {
        $conversation->messages()->create(['role' => 'user', 'content' => $text]);
        $conversation->title ??= mb_substr($text, 0, 60);
        $conversation->touch();
        $conversation->save();

        $this->continue($conversation);
    }

    /** Runs the model until it answers in words (or waits for a confirmation). */
    public function continue(NiaConversation $conversation): void
    {
        $actions = Action::all();
        $tools = array_values(array_map(fn (string $class) => [
            'name' => $class::name(),
            'description' => app($class)->toolDescription(),
            'parameters' => (new ActionTool(app($class)))->toArray()['inputSchema'] ?? ['type' => 'object'],
        ], $actions));

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $answer = $this->provider->chat($this->history($conversation), $tools);

            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $answer['content'],
                'tool_calls' => $answer['tool_calls'] ?: null,
            ]);

            if ($answer['tool_calls'] === []) {
                return;
            }

            $waiting = false;
            foreach ($answer['tool_calls'] as $call) {
                [$log, $result] = $this->call($conversation, $actions[$call['name']] ?? null, $call);
                $waiting = $waiting || $log?->status === 'pending';
                $conversation->messages()->create([
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'action_log_id' => $log?->id,
                    'content' => json_encode($result),
                ]);
            }

            if ($waiting) {
                return; // resumes when the card is confirmed or cancelled
            }
        }
    }

    /**
     * @param  class-string<Action>|null  $class
     * @param  array{id: string, name: string, arguments: array<string, mixed>}  $call
     * @return array{0: NiaActionLog|null, 1: mixed}
     */
    private function call(NiaConversation $conversation, ?string $class, array $call): array
    {
        if ($class === null) {
            return [null, ['error' => "No tool called {$call['name']}."]];
        }

        $log = NiaActionLog::create([
            'conversation_id' => $conversation->id,
            'action' => $call['name'],
            'input' => $call['arguments'],
            'status' => 'pending',
        ]);

        if (app($class)->requiresConfirmation) {
            return [$log, ['status' => 'waiting for the user to confirm or cancel in the app']];
        }

        return [$log, self::run($log)];
    }

    /** Runs a logged action, recording what it changed so it can be undone. */
    public static function run(NiaActionLog $log): mixed
    {
        $class = Action::all()[$log->action];

        try {
            [$result, $undo] = ChangeRecorder::record(fn () => app($class)->run([...$log->input, ...self::source($class)]));
            $output = json_decode((string) json_encode($result), true);
            $log->update(['status' => 'done', 'output' => is_array($output) ? $output : ['result' => $output], 'undo' => $undo]);

            return $output;
        } catch (ValidationException $e) {
            $log->update(['status' => 'failed', 'output' => ['errors' => $e->errors()]]);

            return ['errors' => $e->errors()];
        } catch (Throwable $e) {
            report($e);
            $log->update(['status' => 'failed', 'output' => ['error' => $e->getMessage()]]);

            return ['error' => 'Something went wrong running that.'];
        }
    }

    /**
     * Tag records Nia creates, where the Action supports it.
     *
     * @param  class-string<Action>  $class
     * @return array<string, string>
     */
    private static function source(string $class): array
    {
        $rule = app($class)->rules()['source'] ?? [];
        $rules = is_array($rule) ? $rule : [$rule];

        return collect($rules)->contains(fn ($r) => is_string($r) && str_starts_with($r, 'in:') && str_contains($r, 'nia')) ? ['source' => 'nia'] : [];
    }

    /** @return list<array<string, mixed>> */
    private function history(NiaConversation $conversation): array
    {
        $messages = [['role' => 'system', 'content' => self::systemPrompt()]];

        foreach ($conversation->messages()->latest('id')->limit(40)->get()->reverse() as $message) {
            /** @var NiaMessage $message */
            $messages[] = match ($message->role) {
                'assistant' => array_filter([
                    'role' => 'assistant',
                    'content' => $message->content,
                    'tool_calls' => $message->tool_calls ? array_map(fn (array $c) => [
                        'id' => $c['id'], 'type' => 'function',
                        'function' => ['name' => $c['name'], 'arguments' => json_encode((object) $c['arguments'])],
                    ], $message->tool_calls) : null,
                ], fn ($v) => $v !== null),
                'tool' => ['role' => 'tool', 'tool_call_id' => $message->tool_call_id, 'content' => (string) $message->content],
                default => ['role' => 'user', 'content' => (string) $message->content],
            };
        }

        // A window can start mid tool-exchange; drop leading tool messages the model can't pair.
        while (count($messages) > 1 && $messages[1]['role'] === 'tool') {
            array_splice($messages, 1, 1);
        }

        return $messages;
    }

    public static function systemPrompt(): string
    {
        $tasks = Task::where('status', 'open')->where('due_at', '<=', today()->endOfDay())->orderBy('due_at')->limit(10)->pluck('title')->implode('; ');
        $bills = RecurringBill::whereDate('next_due_on', '<=', today()->addDays(7))->orderBy('next_due_on')->get()
            ->map(fn (RecurringBill $b) => "{$b->name} {$b->next_due_on->toDateString()}")->implode('; ');
        $streak = app(PracticeStats::class)->run([])['streak'];

        return implode("\n", [
            'You are '.app_setting('assistant_name').', the personal assistant inside '.app_setting('app_name').' for '.config('lifeos.owner.name').'.',
            'Now: '.now()->format('l j F Y, H:i').' ('.config('app.timezone').'). Money is whole '.config('lifeos.currency').' (no decimals).',
            'Use the tools to read and change data; never invent records. Edits, deletes and money moves wait for the user to confirm in the app, so say so briefly.',
            'Be brief and warm. Today: tasks: '.($tasks ?: 'none').'. Bills due this week: '.($bills ?: 'none').". Practice streak: {$streak} days.",
        ]);
    }
}
