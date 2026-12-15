<?php

namespace App\Actions;

use App\Models\Person;

class AddPerson extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:people,id'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function descriptions(): array
    {
        return ['phone' => 'Their MoMo number, e.g. 0772123456; used to spot money sent to them'];
    }

    public function handle(array $input): mixed
    {
        return Person::create($input);
    }

    public function toolDescription(): string
    {
        return 'Save a person (e.g. Mum) so you can track who owes whom.';
    }
}
