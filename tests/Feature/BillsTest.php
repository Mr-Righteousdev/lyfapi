<?php

use App\Actions\AddAccount;
use App\Actions\AddBill;
use App\Actions\DeleteBill;
use App\Actions\EditBill;
use App\Actions\ListBills;
use App\Actions\PayBill;
use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Transaction;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');
    $this->cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash', 'balance' => 500_000]);
    $this->utilities = Category::create(['name' => 'Utilities']);
});

function bill(array $overrides = []): RecurringBill
{
    return app(AddBill::class)->run([
        'name' => 'Yaka',
        'amount' => 50_000,
        'cadence' => 'monthly',
        'next_due_on' => '2026-12-20',
        'category_id' => test()->utilities->id,
        ...$overrides,
    ]);
}

it('adds a bill with defaults and serialises the due date as a plain date', function () {
    $bill = bill();

    expect($bill->remind_days_before)->toBe(1)
        ->and($bill->auto_log)->toBeFalse()
        ->and($bill->fresh()->toArray()['next_due_on'])->toBe('2026-12-20');
});

it('needs an account to auto-log', function () {
    expect(fn () => bill(['auto_log' => true]))->toThrow(ValidationException::class);
    expect(bill(['auto_log' => true, 'account_id' => $this->cash->id])->auto_log)->toBeTrue();

    $manual = bill();
    expect(fn () => app(EditBill::class)->run(['id' => $manual->id, 'auto_log' => true]))->toThrow(ValidationException::class);
});

it('pays a bill: logs the expense and moves to the next due date', function () {
    $bill = bill();
    $transactionId = strtolower((string) Str::ulid());

    $result = app(PayBill::class)->run(['bill_id' => $bill->id, 'account_id' => $this->cash->id, 'transaction_id' => $transactionId]);

    expect($result['transaction'])->toMatchArray(['id' => $transactionId, 'amount' => 50_000, 'note' => 'Yaka', 'source' => 'bill', 'category_id' => $this->utilities->id])
        ->and($bill->fresh()->next_due_on->toDateString())->toBe('2027-01-20')
        ->and($this->cash->fresh()->balance)->toBe(450_000);
});

it('asks which account when the bill has none', function () {
    expect(fn () => app(PayBill::class)->run(['bill_id' => bill()->id]))->toThrow(ValidationException::class)
        ->and(Transaction::count())->toBe(0);
});

it('advances weekly bills by a week and month-end bills without overflow', function () {
    $weekly = bill(['cadence' => 'weekly', 'account_id' => $this->cash->id]);
    $monthEnd = bill(['next_due_on' => '2027-01-31', 'account_id' => $this->cash->id]);

    app(PayBill::class)->run(['bill_id' => $weekly->id]);
    app(PayBill::class)->run(['bill_id' => $monthEnd->id]);

    expect($weekly->fresh()->next_due_on->toDateString())->toBe('2026-12-27')
        ->and($monthEnd->fresh()->next_due_on->toDateString())->toBe('2027-02-28');
});

it('lists bills due soon, soonest first', function () {
    bill(['name' => 'Internet', 'next_due_on' => '2027-01-05']);
    bill(['name' => 'Water', 'next_due_on' => '2026-12-10']); // overdue
    bill(['name' => 'Yaka']);

    $names = fn (array $in) => collect(app(ListBills::class)->run($in)['bills'])->pluck('name')->all();

    expect($names([]))->toBe(['Water', 'Yaka', 'Internet'])
        ->and($names(['due_within_days' => 7]))->toBe(['Water', 'Yaka']);
});

it('deletes a bill but keeps its past payments', function () {
    $bill = bill(['account_id' => $this->cash->id]);
    app(PayBill::class)->run(['bill_id' => $bill->id]);

    app(DeleteBill::class)->run(['id' => $bill->id]);

    expect(RecurringBill::count())->toBe(0)->and(Transaction::count())->toBe(1);
});

it('auto-logs due bills daily, catching up missed periods, and never double-logs', function () {
    $auto = bill(['cadence' => 'weekly', 'next_due_on' => '2026-12-01', 'auto_log' => true, 'account_id' => $this->cash->id]);
    $manual = bill(['next_due_on' => '2026-12-01']);
    $future = bill(['next_due_on' => '2026-12-31', 'auto_log' => true, 'account_id' => $this->cash->id]);

    // Due 1, 8 and 15 Dec; today is the 15th.
    $this->artisan('bills:process')->assertSuccessful();
    $this->artisan('bills:process')->assertSuccessful();

    expect(Transaction::where('note', 'Yaka')->pluck('occurred_at')->map->format('Y-m-d H:i')->sort()->values()->all())
        ->toBe(['2026-12-01 09:00', '2026-12-08 09:00', '2026-12-15 09:00'])
        ->and($auto->fresh()->next_due_on->toDateString())->toBe('2026-12-22')
        ->and($manual->fresh()->next_due_on->toDateString())->toBe('2026-12-01')
        ->and($future->fresh()->next_due_on->toDateString())->toBe('2026-12-31')
        ->and($this->cash->fresh()->balance)->toBe(500_000 - 3 * 50_000);
});

it('is scheduled daily at 06:00', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'bills:process'));

    expect($event?->expression)->toBe('0 6 * * *');
});
