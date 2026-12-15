<?php

namespace App\Actions;

use App\Models\Schedule;
use App\Models\ScheduleBlock;
use Illuminate\Support\Carbon;

class TodayTimeline extends Action
{
    public function rules(): array
    {
        return ['date' => ['nullable', 'date_format:Y-m-d']];
    }

    public function descriptions(): array
    {
        return ['date' => 'YYYY-MM-DD; defaults to today'];
    }

    public function handle(array $input): mixed
    {
        $date = isset($input['date']) ? Carbon::parse($input['date']) : today();
        $schedules = Schedule::pluck('name', 'id');

        return [
            'date' => $date->toDateString(),
            'blocks' => ScheduleBlock::where('weekday', $date->dayOfWeekIso)->orderBy('start_time')->get()
                ->map(fn (ScheduleBlock $b) => [...$b->toArray(), 'schedule' => $schedules[$b->schedule_id] ?? null]),
        ];
    }

    public function toolDescription(): string
    {
        return "A day's timetable blocks (piano, class, choir…) in time order.";
    }
}
