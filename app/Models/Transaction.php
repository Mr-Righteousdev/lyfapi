<?php

namespace App\Models;

use App\Casts\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property CarbonImmutable $occurred_at
 * @property int $amount
 * @property string $type
 *
 * Input is validated by Actions, so the model is unguarded.
 */
#[Unguarded]
class Transaction extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'occurred_at' => LocalDateTime::class];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Create a transaction and move its account balance.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function record(array $attributes): self
    {
        $transaction = static::create([...$attributes, 'occurred_at' => $attributes['occurred_at'] ?? now()]);
        Account::whereKey($transaction->account_id)->increment('balance', $transaction->balanceEffect());

        return $transaction;
    }

    /**
     * How this transaction moves its account balance. `lent` is money out to a person and `repaid` money in
     * from one (whichever way the IOU points); neither is spending or income. Transfers are handled when M-02b adds them.
     */
    public function balanceEffect(): int
    {
        return match ($this->type) {
            'income', 'repaid' => $this->amount,
            'expense', 'lent' => -$this->amount,
            default => 0,
        };
    }
}
