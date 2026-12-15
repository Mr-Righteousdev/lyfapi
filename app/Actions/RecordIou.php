<?php

namespace App\Actions;

use App\Models\Iou;
use App\Models\Transaction;
use Illuminate\Validation\Rule;

class RecordIou extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:ious,id'],
            'person_id' => ['required', 'string', Rule::exists('people', 'id')->withoutTrashed()],
            'direction' => ['required', 'in:they_owe_me,i_owe_them'],
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'occurred_on' => ['nullable', 'date_format:Y-m-d'],
            'remind_on' => ['nullable', 'date_format:Y-m-d'],
            'account_id' => ['nullable', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'transaction_id' => ['sometimes', 'ulid', 'unique:transactions,id'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'amount' => 'Whole UGX',
            'reason' => 'What it was for, e.g. "Sugar + soap" or "Sent for Yaka"',
            'occurred_on' => 'YYYY-MM-DD; defaults to today',
            'remind_on' => 'YYYY-MM-DD to get a reminder that day',
            'account_id' => 'If money moved through one of my accounts: lent out of it, or (i_owe_them) received into it. Not counted as spending or income.',
            'transaction_id' => 'Optional ULID for the transaction this creates',
        ];
    }

    public function handle(array $input): mixed
    {
        $transaction = isset($input['account_id']) ? Transaction::record([
            'id' => $input['transaction_id'] ?? null,
            'account_id' => $input['account_id'],
            'amount' => $input['amount'],
            'type' => $input['direction'] === 'they_owe_me' ? 'lent' : 'repaid',
            'note' => $input['reason'],
            'occurred_at' => $input['occurred_on'] ?? null,
        ]) : null;

        return Iou::create([
            ...collect($input)->only('id', 'person_id', 'direction', 'amount', 'reason', 'remind_on')->all(),
            'occurred_on' => $input['occurred_on'] ?? today(),
            'transaction_id' => $transaction?->id,
        ]);
    }

    public function toolDescription(): string
    {
        return 'Record that someone owes me money (e.g. Mum owes me UGX 20,000 for sugar), or that I owe them.';
    }
}
