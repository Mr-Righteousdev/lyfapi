<?php

namespace App\Actions;

use App\Models\RecurringBill;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EditBill extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('recurring_bills', 'id')->withoutTrashed()],
            'name' => ['sometimes', 'string', 'max:100'],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'category_id' => ['sometimes', 'nullable', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'account_id' => ['sometimes', 'nullable', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'cadence' => ['sometimes', 'in:monthly,weekly'],
            'next_due_on' => ['sometimes', 'date_format:Y-m-d'],
            'remind_days_before' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'auto_log' => ['sometimes', 'boolean'],
        ];
    }

    public function handle(array $input): mixed
    {
        $bill = RecurringBill::whereKey($input['id'])->firstOrFail();
        $bill->fill(Arr::except($input, 'id'));

        if ($bill->auto_log && $bill->account_id === null) {
            throw ValidationException::withMessages(['account_id' => 'Choose an account to auto-pay from.']);
        }

        $bill->save();

        return $bill;
    }

    public function toolDescription(): string
    {
        return 'Change a recurring bill: name, amount, account, cadence, next due date, reminder or auto-log.';
    }
}
