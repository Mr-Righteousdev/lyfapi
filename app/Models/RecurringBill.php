<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $next_due_on
 * @property string $cadence
 * @property int $amount
 * @property string $name
 * @property string|null $account_id
 * @property string|null $category_id
 *
 * Input is validated by Actions, so the model is unguarded.
 */
#[Unguarded]
class RecurringBill extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        // date:Y-m-d so the phone gets "2026-12-20", not a UTC timestamp that can land on the previous day.
        return ['amount' => 'integer', 'next_due_on' => 'date:Y-m-d', 'auto_log' => 'boolean', 'remind_days_before' => 'integer'];
    }

    /** Move to the next due date. Mirrored in the app's bills_screen.dart (advanceDue). */
    public function advance(): void
    {
        // ponytail: a bill due on the 31st drifts to the 28th after February (no anchor day stored). Add `due_day` if that matters.
        $this->next_due_on = $this->cadence === 'weekly'
            ? $this->next_due_on->addWeek()
            : $this->next_due_on->addMonthNoOverflow();
        $this->save();
    }
}
