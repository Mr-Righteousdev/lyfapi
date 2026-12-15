<?php

namespace App\Actions;

use App\Models\Task;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EditTask extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('tasks', 'id')->withoutTrashed()],
            'title' => ['sometimes', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'remind_at' => ['sometimes', 'nullable', 'date'],
            'repeat_rule' => ['sometimes', 'nullable', 'regex:'.Task::RULE],
            'source' => ['sometimes', 'in:manual,mum,capture,nia,rent'],
            'status' => ['sometimes', 'in:open,done'],
        ];
    }

    public function handle(array $input): mixed
    {
        $task = Task::whereKey($input['id'])->firstOrFail();
        $task->update(Arr::except($input, 'id'));

        return $task;
    }

    public function toolDescription(): string
    {
        return "Change a task's title, notes, due time, reminder, repeat rule or status.";
    }
}
