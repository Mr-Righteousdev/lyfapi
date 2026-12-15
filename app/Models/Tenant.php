<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property Carbon $move_in_on
 * @property int $rent_due_day
 * @property Unit $unit
 */
#[Unguarded]
class Tenant extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['move_in_on' => 'date:Y-m-d', 'rent_due_day' => 'integer', 'active' => 'boolean'];
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasMany<RentPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(RentPayment::class);
    }

    /**
     * Paid / partial / owing for a month, plus arrears since move-in up to that month.
     * ponytail: uses today's rent for every past month; store rent per period if rents change often.
     *
     * @return array{tenant_id: string, name: string, unit: string, period: string, rent: int, paid: int, status: string, arrears: int, due_on: string}
     */
    public function rentStatus(string $period): array
    {
        $rent = (int) $this->unit->monthly_rent;
        $month = Carbon::parse($period.'-01');
        $paid = (int) $this->payments()->where('period', $period)->sum('amount_paid');
        $months = max(0, (int) $this->move_in_on->copy()->startOfMonth()->diffInMonths($month) + 1);
        $paidToDate = (int) $this->payments()->where('period', '<=', $period)->sum('amount_paid');

        return [
            'tenant_id' => $this->id,
            'name' => $this->name,
            'unit' => $this->unit->label,
            'period' => $period,
            'rent' => $rent,
            'paid' => $paid,
            'status' => $paid >= $rent ? 'paid' : ($paid > 0 ? 'partial' : 'owing'),
            'arrears' => max(0, $months * $rent - $paidToDate),
            'due_on' => $month->copy()->day(min($this->rent_due_day, $month->daysInMonth))->toDateString(),
        ];
    }
}
