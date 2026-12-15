<?php

namespace App\Actions;

use App\Models\RecurringBill;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Records the bill's expense and moves it to its next due date. Also used by the daily auto-log job. */
class PayBill extends Action
{
    public function rules(): array
    {
        return [
            'bill_id' => ['required', 'string', Rule::exists('recurring_bills', 'id')->withoutTrashed()],
            'transaction_id' => ['sometimes', 'ulid', 'unique:transactions,id'],
            'account_id' => ['nullable', 'string'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'account_id' => "Defaults to the bill's account",
            'amount' => "Whole UGX; defaults to the bill's amount",
            'transaction_id' => 'Optional ULID for the expense this creates',
        ];
    }

    public function handle(array $input): mixed
    {
        $bill = RecurringBill::whereKey($input['bill_id'])->firstOrFail();
        $accountId = $input['account_id'] ?? $bill->account_id;

        if ($accountId === null) {
            throw ValidationException::withMessages(['account_id' => 'Which account did you pay from?']);
        }

        $transaction = app(AddExpense::class)->run(array_filter([
            'id' => $input['transaction_id'] ?? null,
            'account_id' => $accountId,
            'category_id' => $bill->category_id,
            'amount' => $input['amount'] ?? $bill->amount,
            'note' => $bill->name,
            'occurred_at' => $input['paid_at'] ?? null,
            'source' => 'bill',
        ], fn ($value) => $value !== null));

        $bill->advance();

        return ['bill' => $bill, 'transaction' => $transaction];
    }

    public function toolDescription(): string
    {
        return 'Mark a recurring bill as paid: records the expense and moves the bill to its next due date.';
    }
}
