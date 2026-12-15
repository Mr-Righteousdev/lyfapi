<?php

use App\Actions\AddAccount;
use App\Actions\AddExpense;
use App\Actions\AddPerson;
use App\Actions\ForgiveIou;
use App\Actions\MonthSummary;
use App\Actions\PersonBalance;
use App\Actions\RecordIou;
use App\Actions\RecordIouPayment;
use App\Models\Iou;
use App\Models\IouPayment;
use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 12:00:00');
    $this->cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash', 'balance' => 100_000]);
    $this->mum = app(AddPerson::class)->run(['name' => 'Mum', 'phone' => '0772000000']);
});

function owe(array $overrides = []): Iou
{
    return app(RecordIou::class)->run([
        'person_id' => test()->mum->id,
        'direction' => 'they_owe_me',
        'amount' => 20_000,
        'reason' => 'Sugar + soap',
        ...$overrides,
    ]);
}

it('never counts lent or repaid money as spending or income', function () {
    app(AddExpense::class)->run(['account_id' => $this->cash->id, 'amount' => 5_000]);
    owe(['account_id' => $this->cash->id]);
    app(RecordIouPayment::class)->run(['person_id' => $this->mum->id, 'amount' => 20_000, 'account_id' => $this->cash->id]);

    $summary = app(MonthSummary::class)->run([]);

    expect($summary['spent'])->toBe(5_000)
        ->and($summary['income'])->toBe(0)
        ->and($this->cash->fresh()->balance)->toBe(95_000); // -5k spent, -20k lent, +20k repaid
});

it('settles several IOUs oldest first with one payment', function () {
    $old = owe(['amount' => 10_000, 'occurred_on' => '2026-12-01']);
    $mid = owe(['amount' => 15_000, 'occurred_on' => '2026-12-05']);
    $new = owe(['amount' => 20_000]);

    $result = app(RecordIouPayment::class)->run(['person_id' => $this->mum->id, 'amount' => 30_000]);

    expect([$old->fresh()->status, $mid->fresh()->status, $new->fresh()->status])->toBe(['settled', 'settled', 'partly_paid'])
        ->and($new->fresh()->paid)->toBe(5_000)
        ->and($result['balance']['net'])->toBe(15_000)
        ->and(IouPayment::count())->toBe(3)
        ->and($result['transaction'])->toBeNull();
});

it('refuses payments bigger than what is owed', function () {
    owe();

    expect(fn () => app(RecordIouPayment::class)->run(['person_id' => $this->mum->id, 'amount' => 25_000]))
        ->toThrow(ValidationException::class);
});

it('forgiving turns the unpaid part of a loan into an expense without moving the balance', function () {
    $iou = owe(['account_id' => $this->cash->id]);
    app(RecordIouPayment::class)->run(['person_id' => $this->mum->id, 'amount' => 5_000, 'account_id' => $this->cash->id]);

    $result = app(ForgiveIou::class)->run(['id' => $iou->id]);

    expect($iou->fresh()->status)->toBe('forgiven')
        ->and($result['transaction'])->toMatchArray(['type' => 'expense', 'amount' => 15_000, 'note' => 'Forgave Mum: Sugar + soap'])
        ->and(Transaction::find($iou->transaction_id)->amount)->toBe(5_000)
        ->and($this->cash->fresh()->balance)->toBe(85_000)
        ->and(app(MonthSummary::class)->run([])['spent'])->toBe(15_000);

    expect(fn () => app(ForgiveIou::class)->run(['id' => $iou->id]))->toThrow(ValidationException::class);
});

it('forgiving an untouched loan replaces it entirely', function () {
    $iou = owe(['account_id' => $this->cash->id]);

    app(ForgiveIou::class)->run(['id' => $iou->id]);

    expect(Transaction::pluck('type')->all())->toBe(['expense'])
        ->and($this->cash->fresh()->balance)->toBe(80_000);
});

it('nets what they owe against what I owe and their money I hold', function () {
    owe(['amount' => 45_000]);
    owe(['direction' => 'i_owe_them', 'amount' => 5_000, 'reason' => 'Boda']);
    app(AddAccount::class)->run(['name' => "Mum's money", 'type' => 'held', 'balance' => 10_000, 'person_id' => $this->mum->id]);

    $balance = app(PersonBalance::class)->run(['person_id' => $this->mum->id]);

    expect($balance)->toMatchArray(['owed_to_me' => 45_000, 'i_owe' => 5_000, 'holding' => 10_000, 'net' => 30_000])
        ->and($balance['open_ious'])->toHaveCount(2)
        ->and(app(PersonBalance::class)->run([])['people'][0]['net'])->toBe(30_000);
});

it('serialises IOU dates as plain dates', function () {
    expect(owe(['remind_on' => '2026-12-20'])->fresh()->toArray())
        ->toMatchArray(['occurred_on' => '2026-12-15', 'remind_on' => '2026-12-20', 'status' => 'open', 'paid' => 0]);
});
