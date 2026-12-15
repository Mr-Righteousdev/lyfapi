<?php

namespace App\Actions;

use App\Models\PracticeRoutine;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Renames and/or replaces the parts (in the given order). */
class EditRoutine extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('practice_routines', 'id')->withoutTrashed()],
            'name' => ['sometimes', 'string', 'max:100'],
            'parts' => ['sometimes', 'array', 'min:1', 'max:30'],
            'parts.*.id' => ['sometimes', 'ulid', 'distinct'],
            'parts.*.name' => ['required', 'string', 'max:100'],
            'parts.*.minutes' => ['required', 'integer', 'min:1', 'max:240'],
        ];
    }

    public function descriptions(): array
    {
        return ['parts' => 'The full new list of parts in order; existing part ids keep their identity'];
    }

    public function handle(array $input): mixed
    {
        $routine = PracticeRoutine::whereKey($input['id'])->firstOrFail();

        if (isset($input['name'])) {
            $routine->update(['name' => $input['name']]);
        }

        if (isset($input['parts'])) {
            $keep = array_filter(array_column($input['parts'], 'id'));
            $routine->parts()->whereNotIn('id', $keep)->delete();

            foreach (array_values($input['parts']) as $i => $part) {
                $routine->parts()->updateOrCreate(['id' => $part['id'] ?? strtolower((string) Str::ulid())], [
                    'name' => $part['name'], 'minutes' => $part['minutes'], 'position' => $i + 1,
                ]);
            }
        }

        return $routine->load('parts');
    }

    public function toolDescription(): string
    {
        return 'Rename a practice routine or change, reorder, add or remove its parts.';
    }
}
