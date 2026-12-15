<?php

namespace App\Actions;

use App\Models\Property;

class AddProperty extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:properties,id'],
            'name' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function handle(array $input): mixed
    {
        return Property::create($input);
    }

    public function toolDescription(): string
    {
        return "Add one of Mum's rental properties.";
    }
}
