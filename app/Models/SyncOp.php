<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $action
 * @property string $status
 * @property array<string, mixed> $response
 */
#[Fillable(['id', 'action', 'status', 'response'])]
class SyncOp extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['response' => 'array'];
    }
}
