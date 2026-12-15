<?php

namespace App\Actions;

use App\Models\ScheduleBlock;
use Illuminate\Validation\Rule;

class AddBlock extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:schedule_blocks,id'],
            'schedule_id' => ['required', 'string', Rule::exists('schedules', 'id')->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'remind_minutes_before' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ];
    }

    public function descriptions(): array
    {
        return ['weekday' => '1 = Monday … 7 = Sunday', 'start_time' => 'HH:MM, 24-hour'];
    }

    public function handle(array $input): mixed
    {
        return ScheduleBlock::create($input);
    }

    public function toolDescription(): string
    {
        return 'Add a weekly time block to a timetable, e.g. Choir on Saturday 14:00–16:00.';
    }
}
