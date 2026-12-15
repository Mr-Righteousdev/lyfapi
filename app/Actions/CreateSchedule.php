<?php

namespace App\Actions;

use App\Models\Schedule;

class CreateSchedule extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:schedules,id'],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function descriptions(): array
    {
        return ['color' => 'Hex like #3B6EA5'];
    }

    public function handle(array $input): mixed
    {
        return Schedule::create($input);
    }

    public function toolDescription(): string
    {
        return 'Create a timetable, e.g. Piano, Class or Choir.';
    }
}
