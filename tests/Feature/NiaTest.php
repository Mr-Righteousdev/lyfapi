<?php

use App\Actions\AddAccount;
use App\Models\NiaActionLog;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Nia\Agent;
use App\Nia\ModelProvider;
use Illuminate\Support\Facades\Http;

/** A model that replays scripted answers. */
class ScriptedProvider implements ModelProvider
{
    /** @var list<array<string, mixed>> */
    public array $seen = [];

    /** @param list<array{content: string|null, tool_calls: list<array<string, mixed>>}> $script */
    public function __construct(public array $script) {}

    public function chat(array $messages, array $tools): array
    {
        $this->seen[] = $messages;

        return array_shift($this->script) ?? ['content' => 'Done.', 'tool_calls' => []];
    }
}

function call(string $name, array $arguments, string $id = 'c1'): array
{
    return ['content' => null, 'tool_calls' => [['id' => $id, 'name' => $name, 'arguments' => $arguments]]];
}

beforeEach(function () {
    $this->travelTo('2026-12-15 12:00:00');
    $this->cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash', 'balance' => 100_000]);
    $this->user = User::factory()->create();
});

function useProvider(ModelProvider $provider): void
{
    app()->bind(Agent::class, fn () => new Agent($provider));
}

it('runs tool calls through Actions, tags them as Nia, and answers', function () {
    $provider = new ScriptedProvider([
        call('add-expense', ['account_id' => test()->cash->id, 'amount' => 15_000, 'note' => 'Lunch']),
        ['content' => 'Logged lunch, UGX 15,000.', 'tool_calls' => []],
    ]);
    useProvider($provider);

    $response = $this->actingAs($this->user)->postJson('/api/nia/messages', ['content' => 'I spent 15k on lunch'])->assertOk();

    expect(Transaction::first())->amount->toBe(15_000)->source->toBe('nia')
        ->and($response->json('messages.*.role'))->toBe(['user', 'assistant', 'tool', 'assistant'])
        ->and($response->json('messages.2.action.status'))->toBe('done')
        ->and($provider->seen[0][0]['content'])->toContain('Africa/Kampala');
});

it('turns confirm-required actions into cards; confirming runs them and resumes the model', function () {
    $t = Transaction::record(['account_id' => $this->cash->id, 'amount' => 10_000, 'type' => 'expense']);
    useProvider(new ScriptedProvider([call('delete-transaction', ['id' => $t->id]), ['content' => 'Deleted.', 'tool_calls' => []]]));

    $first = $this->actingAs($this->user)->postJson('/api/nia/messages', ['content' => 'delete that'])->assertOk();
    $log = NiaActionLog::sole();

    expect($log->status)->toBe('pending')->and(Transaction::count())->toBe(1)
        ->and(collect($first->json('messages'))->last()['role'])->toBe('tool');

    $this->postJson("/api/nia/actions/{$log->id}/confirm", ['approve' => true])->assertOk()
        ->assertJsonPath('messages.3.content', 'Deleted.');

    expect(Transaction::count())->toBe(0)->and($this->cash->fresh()->balance)->toBe(100_000);
});

it('undoes what an action changed, including balances', function () {
    useProvider(new ScriptedProvider([call('add-expense', ['account_id' => test()->cash->id, 'amount' => 20_000])]));
    $this->actingAs($this->user)->postJson('/api/nia/messages', ['content' => 'spent 20k'])->assertOk();
    expect($this->cash->fresh()->balance)->toBe(80_000);

    $this->postJson('/api/nia/actions/'.NiaActionLog::sole()->id.'/undo')->assertOk()->assertJsonPath('status', 'undone');

    expect(Transaction::count())->toBe(0)->and($this->cash->fresh()->balance)->toBe(100_000);
    $this->postJson('/api/nia/actions/'.NiaActionLog::sole()->id.'/undo')->assertUnprocessable();
});

it('says calmly when not connected, and stores settings with the key encrypted', function () {
    $this->actingAs($this->user)->postJson('/api/nia/messages', ['content' => 'hi'])
        ->assertStatus(409)->assertJsonPath('not_connected', true);

    $this->putJson('/api/nia/settings', ['base_url' => 'https://llm.example/v1', 'api_key' => 'sk-secret', 'model' => 'm', 'enabled' => true])
        ->assertOk()->assertJsonPath('connected', true)->assertJsonPath('has_key', true)->assertJsonMissing(['api_key' => 'sk-secret']);

    expect(Setting::find('nia.api_key')->value)->not->toContain('sk-secret');

    Http::fake(['llm.example/*' => Http::response(['choices' => [['message' => ['content' => 'Hello!']]]])]);
    $this->postJson('/api/nia/settings/test')->assertJson(['ok' => true, 'reply' => 'Hello!']);
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk-secret'));
});

it('exports, renames the app and rotates tokens', function () {
    $token = $this->user->createToken('phone')->plainTextToken;
    $headers = ['Authorization' => "Bearer {$token}"];

    $this->getJson('/api/export', $headers)->assertOk()->assertJsonPath('accounts.0.name', 'Cash');
    $this->putJson('/api/settings', ['assistant_name' => 'Ada'], $headers)->assertOk();
    $this->getJson('/api/meta')->assertJsonPath('assistant_name', 'Ada');

    $new = $this->postJson('/api/tokens/rotate', [], $headers)->assertOk()->json('token');
    expect($new)->not->toBe($token)->and($this->user->tokens()->count())->toBe(1);
});

it('backs up the database', function () {
    Storage::fake('local');
    $this->artisan('backup:run')->assertSuccessful();

    expect(Storage::disk('local')->files('backups'))->toHaveCount(1);
});
