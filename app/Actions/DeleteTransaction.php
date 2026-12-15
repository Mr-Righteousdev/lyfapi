<?php

namespace App\Actions;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Validation\Rule;

class DeleteTransaction extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('transactions', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        $transaction = Transaction::whereKey($input['id'])->firstOrFail();

        Account::whereKey($transaction->account_id)->decrement('balance', $transaction->balanceEffect());
        $transaction->delete(); // soft delete, so it can be undone

        return ['deleted' => $transaction->id];
    }

    public function toolDescription(): string
    {
        return 'Delete a transaction and put its amount back on the account balance.';
    }
}
