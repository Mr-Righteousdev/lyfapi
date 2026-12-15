<?php

namespace App\Actions;

use App\Models\Task;
use Illuminate\Validation\Rule;

class SnoozeTask extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('tasks', 'id')->withoutTrashed()],
            'minutes' => ['nullable', 'integer', 'min:1', 'max:43200'],
            'until' => ['nullable', 'date'],
        ];
    }

    public function descriptions(): array
    {
        return ['minutes' => 'Default 60', 'until' => 'ISO date-time; overrides minutes'];
    }

    public function handle(array $input): mixed
    {
        $task = Task::whereKey($input['id'])->firstOrFail();
        $task->update(['remind_at' => $input['until'] ?? now()->addMinutes($input['minutes'] ?? 60)]);

        return $task;
    }

    public function toolDescription(): string
    {
        return "Push a task's reminder later (by minutes, or until a time).";
    }
}
