<?php

namespace App\Actions;

use App\Models\Task;
use Illuminate\Validation\Rule;

class DeleteTask extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('tasks', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        Task::whereKey($input['id'])->firstOrFail()->delete();

        return ['deleted' => $input['id']];
    }

    public function toolDescription(): string
    {
        return 'Delete a task.';
    }
}
