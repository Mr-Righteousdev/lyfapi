<?php

namespace App\Actions;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EditTransaction extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('transactions', 'id')->withoutTrashed()],
            'account_id' => ['sometimes', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'category_id' => ['sometimes', 'nullable', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'occurred_at' => ['sometimes', 'date'],
        ];
    }

    public function handle(array $input): mixed
    {
        $transaction = Transaction::whereKey($input['id'])->firstOrFail();

        // Undo the old effect, apply the new one (the account may have changed too).
        Account::whereKey($transaction->account_id)->decrement('balance', $transaction->balanceEffect());
        $transaction->update(Arr::except($input, 'id'));
        Account::whereKey($transaction->account_id)->increment('balance', $transaction->balanceEffect());

        return $transaction;
    }

    public function toolDescription(): string
    {
        return 'Change an existing transaction (amount, account, category, note or date). Account balances are corrected.';
    }
}
