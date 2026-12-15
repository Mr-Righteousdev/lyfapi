<?php

namespace App\Actions;

use App\Models\Tenant;
use Illuminate\Validation\Rule;

class AddTenant extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:tenants,id'],
            'unit_id' => ['required', 'string', Rule::exists('units', 'id')->withoutTrashed()],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'move_in_on' => ['nullable', 'date_format:Y-m-d'],
            'rent_due_day' => ['nullable', 'integer', 'between:1,31'],
        ];
    }

    public function descriptions(): array
    {
        return ['move_in_on' => 'YYYY-MM-DD; defaults to today', 'rent_due_day' => 'Day of the month rent is due (default 1)'];
    }

    public function handle(array $input): mixed
    {
        return Tenant::create([...$input, 'move_in_on' => $input['move_in_on'] ?? today(), 'rent_due_day' => $input['rent_due_day'] ?? 1]);
    }

    public function toolDescription(): string
    {
        return 'Add a tenant to a unit.';
    }
}
