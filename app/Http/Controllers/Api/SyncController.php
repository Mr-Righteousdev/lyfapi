<?php

namespace App\Http\Controllers\Api;

use App\Actions\Action;
use App\Http\Controllers\Controller;
use App\Models\SyncOp;
use App\Push\Push;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncController extends Controller
{
    /**
     * Runs a batch of outbox ops through their Actions. Idempotent by op id:
     * a replayed op returns its stored result instead of running again.
     * Per-op status: ok (drop it), rejected (bad input, never retry), error (retry later).
     *
     * @return array{results: list<array<string, mixed>>}
     */
    public function push(Request $request): array
    {
        $ops = $request->validate([
            'ops' => ['required', 'array', 'max:100'],
            'ops.*.id' => ['required', 'ulid'],
            'ops.*.action' => ['required', 'string'],
            'ops.*.input' => ['present', 'array'],
        ])['ops'];

        $results = [];
        $failed = false;

        foreach ($ops as $op) {
            // Ops are ordered; after a server error, later ops may depend on the failed one, so they wait too.
            if ($failed) {
                $results[] = ['id' => $op['id'], 'status' => 'error', 'message' => 'Waiting on an earlier op.'];

                continue;
            }

            $stored = SyncOp::find(strtolower($op['id']));
            $result = $stored ? $this->result($stored) : $this->run($op);
            $failed = $result['status'] === 'error';
            $results[] = ['id' => $op['id'], ...$result];
        }

        if (collect($results)->contains('status', 'ok')) {
            Push::syncLater(); // wake the other devices
        }

        return ['results' => $results];
    }

    /**
     * @param  array{id: string, action: string, input: array<string, mixed>}  $op
     * @return array<string, mixed>
     */
    private function run(array $op): array
    {
        $class = Action::all()[$op['action']] ?? null;

        try {
            return DB::transaction(function () use ($op, $class) {
                if ($class === null) {
                    throw ValidationException::withMessages(['action' => "Unknown action [{$op['action']}]."]);
                }

                $data = app($class)->run($op['input']);

                return $this->result($this->store($op, 'ok', ['data' => $data]));
            });
        } catch (ValidationException $e) {
            return $this->result($this->store($op, 'rejected', ['message' => $e->getMessage(), 'errors' => $e->errors()]));
        } catch (\Throwable $e) {
            report($e);

            return ['status' => 'error', 'message' => 'Server error, will retry.'];
        }
    }

    /**
     * @param  array{id: string, action: string}  $op
     * @param  array<string, mixed>  $response
     */
    private function store(array $op, string $status, array $response): SyncOp
    {
        return SyncOp::create(['id' => strtolower($op['id']), 'action' => $op['action'], 'status' => $status, 'response' => $response]);
    }

    /** @return array<string, mixed> */
    private function result(SyncOp $op): array
    {
        return ['status' => $op->status, ...$op->response];
    }

    /**
     * Rows changed since the cursor (soft-deleted ones included, with deleted_at set), keyed by table.
     * The cursor is opaque to the client: send back what you got.
     *
     * @return array{cursor: string, changes: array<string, array<int, mixed>>}
     */
    public function pull(Request $request): array
    {
        $since = $request->validate(['cursor' => ['nullable', 'date']])['cursor'] ?? null;
        $cursor = now()->format('Y-m-d H:i:s');
        $changes = [];

        /** @var class-string<Model> $model */
        foreach (config('lifeos.sync_models') as $model) {
            // ponytail: no pagination and second-precision `>=` (boundary rows re-sent, harmless upserts). Page it if a first sync gets slow.
            $rows = $model::query()
                ->withoutGlobalScope(SoftDeletingScope::class)
                ->when($since, fn ($query) => $query->where('updated_at', '>=', $since))
                ->get();

            if ($rows->isNotEmpty()) {
                $changes[(new $model)->getTable()] = $rows->toArray();
            }
        }

        return ['cursor' => $cursor, 'changes' => $changes];
    }
}
