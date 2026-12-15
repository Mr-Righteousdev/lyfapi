<?php

namespace App\Actions;

use App\Models\Account;
use Illuminate\Validation\Rule;

class AddAccount extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:accounts,id'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,momo_mtn,momo_airtel,bank,held'],
            'balance' => ['nullable', 'integer'],
            'counts_as_mine' => ['nullable', 'boolean'],
            'person_id' => ['nullable', 'string', Rule::exists('people', 'id')->withoutTrashed()],
        ];
    }

    public function descriptions(): array
    {
        return [
            'type' => "`held` is someone else's money you're spending for them (e.g. Mum's money); it never counts as your spending",
            'balance' => 'Opening balance in whole UGX',
            'person_id' => 'For held accounts: whose money it is',
        ];
    }

    public function handle(array $input): mixed
    {
        return Account::create([
            ...$input,
            'balance' => $input['balance'] ?? 0,
            'counts_as_mine' => $input['counts_as_mine'] ?? $input['type'] !== 'held',
        ]);
    }

    public function toolDescription(): string
    {
        return 'Create a money account: cash, MTN/Airtel MoMo, bank, or a held account for money that belongs to someone else.';
    }
}
