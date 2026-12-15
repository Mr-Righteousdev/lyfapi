<?php

namespace App\Actions;

use App\Models\PracticeRoutine;

class CreateRoutine extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:practice_routines,id'],
            'name' => ['required', 'string', 'max:100'],
            'parts' => ['required', 'array', 'min:1', 'max:30'],
            'parts.*.id' => ['sometimes', 'ulid', 'distinct', 'unique:routine_parts,id'],
            'parts.*.name' => ['required', 'string', 'max:100'],
            'parts.*.minutes' => ['required', 'integer', 'min:1', 'max:240'],
        ];
    }

    public function descriptions(): array
    {
        return ['parts' => 'In order, e.g. [{name: "Scales", minutes: 15}, {name: "Chords", minutes: 20}]'];
    }

    public function handle(array $input): mixed
    {
        $routine = PracticeRoutine::create([
            'id' => $input['id'] ?? null,
            'name' => $input['name'],
            'position' => (int) PracticeRoutine::max('position') + 1,
        ]);

        foreach (array_values($input['parts']) as $i => $part) {
            $routine->parts()->create([...$part, 'position' => $i + 1]);
        }

        return $routine->load('parts');
    }

    public function toolDescription(): string
    {
        return 'Create a practice routine made of timed parts, e.g. Evening routine: Scales 15, Chords 20, Sight-reading 15.';
    }
}
