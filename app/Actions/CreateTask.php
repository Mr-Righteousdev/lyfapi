<?php

namespace App\Actions;

use App\Models\Task;

class CreateTask extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:tasks,id'],
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'repeat_rule' => ['nullable', 'regex:'.Task::RULE],
            'source' => ['nullable', 'in:manual,mum,capture,nia,rent'],
            'related_type' => ['nullable', 'string', 'max:50'],
            'related_id' => ['nullable', 'string', 'max:26'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'due_at' => 'ISO date-time (Africa/Kampala if no offset)',
            'remind_at' => 'When to notify; usually due_at or a bit before',
            'repeat_rule' => 'e.g. FREQ=WEEKLY or FREQ=MONTHLY;INTERVAL=2',
            'source' => '`mum` when Mum asked for it',
        ];
    }

    public function handle(array $input): mixed
    {
        return Task::create([...$input, 'source' => $input['source'] ?? 'manual']);
    }

    public function toolDescription(): string
    {
        return 'Create a task or reminder, optionally due at a time, repeating, or marked as from Mum.';
    }
}
