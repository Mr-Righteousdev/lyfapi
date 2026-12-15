<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $direction
 * @property int $amount
 * @property int $paid
 * @property string $status
 * @property string $reason
 * @property string|null $transaction_id
 *
 * Input is validated by Actions, so the model is unguarded.
 */
#[Unguarded]
class Iou extends Model
{
    use HasUlids, SoftDeletes;

    public const OPEN = ['open', 'partly_paid'];

    protected function casts(): array
    {
        // Plain dates so the phone gets "2026-12-20", like bills.
        return ['amount' => 'integer', 'paid' => 'integer', 'occurred_on' => 'date:Y-m-d', 'remind_on' => 'date:Y-m-d'];
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return BelongsTo<Transaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function remaining(): int
    {
        return $this->amount - $this->paid;
    }
}
