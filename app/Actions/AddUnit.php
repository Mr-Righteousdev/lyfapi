<?php

namespace App\Actions;

use App\Models\Unit;
use Illuminate\Validation\Rule;

class AddUnit extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:units,id'],
            'property_id' => ['required', 'string', Rule::exists('properties', 'id')->withoutTrashed()],
            'label' => ['required', 'string', 'max:100'],
            'monthly_rent' => ['required', 'integer', 'min:0'],
        ];
    }

    public function descriptions(): array
    {
        return ['label' => 'e.g. Room 3', 'monthly_rent' => 'Whole UGX'];
    }

    public function handle(array $input): mixed
    {
        return Unit::create($input);
    }

    public function toolDescription(): string
    {
        return 'Add a rentable unit (room, shop, house) to a property.';
    }
}
