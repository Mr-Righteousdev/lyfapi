<?php

namespace App\Actions;

use App\Models\Transaction;
use Illuminate\Validation\Rule;

/** Shared by AddExpense / AddIncome: creates the transaction and moves the account balance. */
abstract class RecordTransaction extends Action
{
    abstract protected function type(): string;

    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:transactions,id'],
            'account_id' => ['required', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'category_id' => ['nullable', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
            'source' => ['nullable', 'in:manual,sms,shopping_list,nia,bill'],
            'external_ref' => ['nullable', 'string', 'max:100', 'unique:transactions,external_ref'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'id' => 'Optional ULID chosen by the client',
            'amount' => 'Whole UGX, no decimals, e.g. 15000',
            'occurred_at' => 'ISO date-time; defaults to now (Africa/Kampala)',
            'external_ref' => 'MoMo transaction ID, used to skip duplicates',
        ];
    }

    public function handle(array $input): mixed
    {
        return Transaction::record([...$input, 'type' => $this->type(), 'source' => $input['source'] ?? 'manual']);
    }
}
