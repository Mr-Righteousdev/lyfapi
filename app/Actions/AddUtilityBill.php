<?php

namespace App\Actions;

use App\Models\UtilityBill;
use Illuminate\Validation\Rule;

class AddUtilityBill extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:utility_bills,id'],
            'unit_id' => ['required', 'string', Rule::exists('units', 'id')->withoutTrashed()],
            'type' => ['required', 'in:water,power'],
            'period' => ['nullable', 'date_format:Y-m'],
            'amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function handle(array $input): mixed
    {
        return UtilityBill::create([...$input, 'period' => $input['period'] ?? now()->format('Y-m')]);
    }

    public function toolDescription(): string
    {
        return 'Add a water or power bill for a unit, to check off later.';
    }
}
