<?php

namespace App\Actions;

use App\Models\RecurringBill;
use Illuminate\Validation\Rule;

class DeleteBill extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('recurring_bills', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        RecurringBill::whereKey($input['id'])->firstOrFail()->delete();

        return ['deleted' => $input['id']];
    }

    public function toolDescription(): string
    {
        return 'Stop tracking a recurring bill. Past payments stay recorded.';
    }
}
