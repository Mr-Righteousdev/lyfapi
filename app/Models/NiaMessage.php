<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $role
 * @property string|null $content
 * @property list<array{id: string, name: string, arguments: array<string, mixed>}>|null $tool_calls
 * @property string|null $tool_call_id
 */
#[Unguarded]
class NiaMessage extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['tool_calls' => 'array'];
    }

    /** @return BelongsTo<NiaActionLog, $this> */
    public function action(): BelongsTo
    {
        return $this->belongsTo(NiaActionLog::class, 'action_log_id');
    }
}
