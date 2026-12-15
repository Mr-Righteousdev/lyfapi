<?php

namespace App\Nia;

use App\Models\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * N-05: records what an Action changed so it can be undone generically.
 * Model created/updated/deleted events give the row changes; account balances (moved with increment queries,
 * which fire no events) are captured as before/after deltas.
 */
class ChangeRecorder
{
    /** @var list<array{class: class-string<Model>, id: string, event: string, original: array<string, mixed>}>|null */
    private static ?array $changes = null;

    public static function boot(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event) {
                $model = $payload[0];
                if (self::$changes !== null && $model instanceof Model && $model->getKey() !== null) {
                    self::$changes[] = [
                        'class' => $model::class,
                        'id' => (string) $model->getKey(),
                        'event' => $event,
                        'original' => $event === 'updated' ? array_intersect_key($model->getRawOriginal(), $model->getChanges()) : [],
                    ];
                }
            });
        }
    }

    /**
     * @param  callable(): mixed  $run
     * @return array{0: mixed, 1: array{models: list<array{class: class-string<Model>, id: string, event: string, original: array<string, mixed>}>, balances: array<string, int>}}
     */
    public static function record(callable $run): array
    {
        $before = Account::pluck('balance', 'id');
        self::$changes = [];

        try {
            $result = $run();
            $models = self::$changes;
        } finally {
            self::$changes = null;
        }

        $balances = Account::pluck('balance', 'id')
            ->map(fn ($balance, $id) => (int) $balance - (int) ($before[$id] ?? 0))
            ->filter()->all();

        return [$result, ['models' => $models, 'balances' => $balances]];
    }

    /** @param array{models: list<array{class: class-string<Model>, id: string, event: string, original: array<string, mixed>}>, balances: array<string, int>} $undo */
    public static function revert(array $undo): void
    {
        DB::transaction(function () use ($undo) {
            foreach (array_reverse($undo['models']) as $change) {
                $class = $change['class'];
                $model = $class::query()->withoutGlobalScopes()->find($change['id']);

                match ($change['event']) {
                    'created' => $model?->delete(),
                    'updated' => $model?->forceFill($change['original'])->save(),
                    // Soft-deleted rows are still found, so this restores them. ponytail: hard deletes aren't undoable; no Action does one.
                    'deleted' => $model?->forceFill(['deleted_at' => null])->save(),
                    default => null,
                };
            }

            foreach ($undo['balances'] as $accountId => $delta) {
                Account::whereKey($accountId)->decrement('balance', $delta);
            }
        });
    }
}
