<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $action
 * @property array<string, mixed> $input
 * @property mixed $output
 * @property string $status
 * @property array{models: list<array{class: class-string<Model>, id: string, event: string, original: array<string, mixed>}>, balances: array<string, int>}|null $undo
 */
#[Unguarded]
class NiaActionLog extends Model
{
    use HasUlids;

    protected $table = 'nia_action_log';

    protected function casts(): array
    {
        return ['input' => 'array', 'output' => 'array', 'undo' => 'array'];
    }
}
