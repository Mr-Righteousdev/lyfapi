<?php

namespace App\Actions;

use App\Models\Task;
use Illuminate\Validation\Rule;

/** Repeating tasks move to their next occurrence instead of closing. */
class CompleteTask extends Action
{
    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('tasks', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        $task = Task::whereKey($input['id'])->firstOrFail();

        if ($task->repeat_rule !== null) {
            $task->advance();
        } else {
            $task->update(['status' => 'done', 'completed_at' => now()]);
        }

        return $task;
    }

    public function toolDescription(): string
    {
        return 'Mark a task done. A repeating task moves to its next date instead.';
    }
}
