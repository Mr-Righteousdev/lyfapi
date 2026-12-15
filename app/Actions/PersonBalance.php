<?php

namespace App\Actions;

use App\Models\Iou;
use App\Models\Person;
use Illuminate\Validation\Rule;

class PersonBalance extends Action
{
    public function rules(): array
    {
        return ['person_id' => ['nullable', 'string', Rule::exists('people', 'id')->withoutTrashed()]];
    }

    public function descriptions(): array
    {
        return ['person_id' => 'Leave out to list everyone with their balances'];
    }

    public function handle(array $input): mixed
    {
        if (! isset($input['person_id'])) {
            return ['people' => Person::orderBy('name')->get()->map(fn (Person $p) => [...$p->only('id', 'name', 'phone'), ...$p->balance()])];
        }

        $person = Person::whereKey($input['person_id'])->firstOrFail();

        return [
            ...$person->only('id', 'name', 'phone'),
            ...$person->balance(),
            'open_ious' => $person->ious()->whereIn('status', Iou::OPEN)->orderBy('occurred_on')->get(),
        ];
    }

    public function toolDescription(): string
    {
        return 'How much a person owes me (net of what I owe them and their money I am holding), with their open IOUs. Without person_id: everyone.';
    }
}
