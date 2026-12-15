<?php

namespace App\Actions;

use App\Models\UtilityBill;
use Illuminate\Validation\Rule;

class MarkUtilityChecked extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('utility_bills', 'id')->withoutTrashed()],
            'status' => ['nullable', 'in:unchecked,checked,paid'],
            'amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function descriptions(): array
    {
        return ['status' => 'Default checked'];
    }

    public function handle(array $input): mixed
    {
        $bill = UtilityBill::whereKey($input['id'])->firstOrFail();
        $bill->update(array_filter(['status' => $input['status'] ?? 'checked', 'amount' => $input['amount'] ?? null], fn ($v) => $v !== null));

        return $bill;
    }

    public function toolDescription(): string
    {
        return 'Mark a utility bill as checked (or paid), optionally with its amount.';
    }
}
