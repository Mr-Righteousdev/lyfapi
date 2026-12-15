<?php

namespace App\Actions;

use App\Models\RecurringBill;

class ListBills extends Action
{
    public function rules(): array
    {
        return ['due_within_days' => ['nullable', 'integer', 'min:0', 'max:366']];
    }

    public function descriptions(): array
    {
        return ['due_within_days' => 'Only bills due (or overdue) within this many days; omit for all'];
    }

    public function handle(array $input): mixed
    {
        $bills = RecurringBill::query()
            ->when(isset($input['due_within_days']), fn ($q) => $q->whereDate('next_due_on', '<=', today()->addDays($input['due_within_days'])))
            ->orderBy('next_due_on')
            ->get();

        return ['bills' => $bills];
    }

    public function toolDescription(): string
    {
        return 'List recurring bills by next due date, optionally only those due soon or overdue.';
    }
}
