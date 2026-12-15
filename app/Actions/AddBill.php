<?php

namespace App\Actions;

use App\Models\RecurringBill;
use Illuminate\Validation\Rule;

class AddBill extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:recurring_bills,id'],
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1'],
            'category_id' => ['nullable', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'account_id' => ['nullable', 'required_if_accepted:auto_log', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'cadence' => ['required', 'in:monthly,weekly'],
            'next_due_on' => ['required', 'date_format:Y-m-d'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
            'auto_log' => ['nullable', 'boolean'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'amount' => 'Whole UGX',
            'next_due_on' => 'YYYY-MM-DD',
            'account_id' => 'Account the bill is paid from; required when auto_log is on',
            'auto_log' => 'Record the expense automatically on the due date',
            'remind_days_before' => 'Default 1',
        ];
    }

    public function handle(array $input): mixed
    {
        return RecurringBill::create([
            ...$input,
            'remind_days_before' => $input['remind_days_before'] ?? 1,
            'auto_log' => $input['auto_log'] ?? false,
        ]);
    }

    public function toolDescription(): string
    {
        return 'Add a recurring bill (e.g. Yaka, water, internet, school fees) with its amount, cadence and next due date.';
    }
}
