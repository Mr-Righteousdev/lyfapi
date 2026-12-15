<?php

use App\Actions\Ping;
use App\Models\SyncOp;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncTestNote extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'sync_test_notes';

    protected $guarded = [];
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('runs each op once; pushing the same batch twice changes nothing', function () {
    $ping = Mockery::mock(Ping::class)->makePartial();
    $ping->shouldReceive('handle')->once()->andReturn(['pong' => 'hi']);
    app()->instance(Ping::class, $ping);

    $batch = ['ops' => [
        ['id' => $ok = (string) Str::ulid(), 'action' => 'ping', 'input' => ['message' => 'hi']],
        ['id' => $bad = (string) Str::ulid(), 'action' => 'ping', 'input' => []],
        ['id' => $unknown = (string) Str::ulid(), 'action' => 'nope', 'input' => []],
    ]];

    $first = $this->postJson('/api/sync/push', $batch)->assertOk()->json('results');
    $second = $this->postJson('/api/sync/push', $batch)->assertOk()->json('results');

    expect($second)->toBe($first)
        ->and(SyncOp::count())->toBe(3)
        ->and($first[0])->toMatchArray(['id' => $ok, 'status' => 'ok', 'data' => ['pong' => 'hi']])
        ->and($first[1])->toMatchArray(['id' => $bad, 'status' => 'rejected'])
        ->and($first[1]['errors'])->toHaveKey('message')
        ->and($first[2])->toMatchArray(['id' => $unknown, 'status' => 'rejected']);
});

it('reports server errors as retryable without storing them', function () {
    $ping = Mockery::mock(Ping::class)->makePartial();
    $ping->shouldReceive('handle')->andThrow(new RuntimeException('boom'));
    app()->instance(Ping::class, $ping);

    $this->postJson('/api/sync/push', ['ops' => [
        ['id' => (string) Str::ulid(), 'action' => 'ping', 'input' => ['message' => 'x']],
        ['id' => (string) Str::ulid(), 'action' => 'nope', 'input' => []],
    ]])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'error')
        ->assertJsonPath('results.1.status', 'error'); // not run, so not stored as rejected

    expect(SyncOp::count())->toBe(0);
});

it('pulls changes since the cursor, including deletes', function () {
    Schema::create('sync_test_notes', function (Blueprint $table) {
        $table->ulid('id')->primary();
        $table->string('text');
        $table->timestamps();
        $table->softDeletes();
    });
    config(['lifeos.sync_models' => [SyncTestNote::class]]);

    $this->travelTo('2026-12-01 10:00:00');
    $old = SyncTestNote::create(['text' => 'old']);
    $gone = SyncTestNote::create(['text' => 'gone']);

    $this->travelTo('2026-12-02 10:00:00');
    $all = $this->getJson('/api/sync/pull')->assertOk();
    expect($all->json('changes.sync_test_notes'))->toHaveCount(2)
        ->and($all->json('cursor'))->toBe('2026-12-02 10:00:00');

    $this->travelTo('2026-12-03 10:00:00');
    $new = SyncTestNote::create(['text' => 'new']);
    $gone->delete();

    $delta = $this->getJson('/api/sync/pull?cursor='.urlencode($all->json('cursor')))->json('changes.sync_test_notes');

    expect(collect($delta)->pluck('id')->sort()->values()->all())->toBe(collect([$new->id, $gone->id])->sort()->values()->all())
        ->and(collect($delta)->firstWhere('id', $gone->id)['deleted_at'])->not->toBeNull()
        ->and(collect($delta)->pluck('id'))->not->toContain($old->id);
});
