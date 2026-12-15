<?php

namespace App\Actions;

use App\Models\RentPayment;
use Illuminate\Validation\Rule;

class RecordRentPayment extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:rent_payments,id'],
            'tenant_id' => ['required', 'string', Rule::exists('tenants', 'id')->withoutTrashed()],
            'amount_paid' => ['required', 'integer', 'min:1'],
            'period' => ['nullable', 'date_format:Y-m'],
            'paid_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function descriptions(): array
    {
        return ['amount_paid' => 'Whole UGX', 'period' => 'YYYY-MM the rent is for; defaults to this month', 'paid_on' => 'YYYY-MM-DD; defaults to today'];
    }

    public function handle(array $input): mixed
    {
        return RentPayment::create([
            ...$input,
            'period' => $input['period'] ?? now()->format('Y-m'),
            'paid_on' => $input['paid_on'] ?? today(),
        ]);
    }

    public function toolDescription(): string
    {
        return "Record rent a tenant paid (Mum's money; not my income).";
    }
}
