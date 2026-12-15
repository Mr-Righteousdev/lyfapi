<?php

namespace App\Actions;

use App\Models\ScheduleBlock;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EditBlock extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('schedule_blocks', 'id')->withoutTrashed()],
            'title' => ['sometimes', 'string', 'max:255'],
            'weekday' => ['sometimes', 'integer', 'between:1,7'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'remind_minutes_before' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1440'],
        ];
    }

    public function handle(array $input): mixed
    {
        $block = ScheduleBlock::whereKey($input['id'])->firstOrFail();
        $block->update(Arr::except($input, 'id'));

        return $block;
    }

    public function toolDescription(): string
    {
        return 'Change a timetable block (title, day, times, location, reminder).';
    }
}
