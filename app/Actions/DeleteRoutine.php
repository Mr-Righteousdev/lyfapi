<?php

namespace App\Actions;

use App\Models\PracticeRoutine;
use Illuminate\Validation\Rule;

class DeleteRoutine extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('practice_routines', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        $routine = PracticeRoutine::whereKey($input['id'])->firstOrFail();
        $routine->parts()->delete();
        $routine->delete();

        return ['deleted' => $input['id']];
    }

    public function toolDescription(): string
    {
        return 'Delete a practice routine (past practice logs stay).';
    }
}
