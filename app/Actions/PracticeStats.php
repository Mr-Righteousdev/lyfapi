<?php

namespace App\Actions;

use App\Models\PracticeLog;
use App\Models\PracticeLogPart;

class PracticeStats extends Action
{
    public function rules(): array
    {
        return [];
    }

    public function handle(array $input): mixed
    {
        $days = PracticeLog::where('started_at', '>=', today()->subDays(400))->get()
            ->map(fn (PracticeLog $log) => $log->started_at->toDateString())->unique()->flip();

        // Streak counts back from today, or from yesterday if today has no practice yet.
        $day = $days->has(today()->toDateString()) ? today() : today()->subDay();
        $streak = 0;
        while ($days->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        $byPart = PracticeLogPart::query()
            ->join('practice_logs', 'practice_logs.id', '=', 'practice_log_parts.practice_log_id')
            ->whereNull('practice_logs.deleted_at')
            ->where('practice_logs.started_at', '>=', today()->subDays(6))
            ->selectRaw('part_name, sum(actual_minutes) as minutes')
            ->groupBy('part_name')->orderByDesc('minutes')->get()
            ->map(fn ($row) => ['part' => $row->part_name, 'minutes' => (int) $row->getAttribute('minutes')]);

        return [
            'streak' => $streak,
            'minutes_this_week' => (int) PracticeLog::where('started_at', '>=', today()->startOfWeek())->sum('duration_minutes'),
            'last_practiced' => PracticeLog::latest('started_at')->first()?->started_at,
            'by_part_7_days' => $byPart,
        ];
    }

    public function toolDescription(): string
    {
        return 'Piano practice stats: streak, minutes this week, last practised, and minutes per part over the last 7 days.';
    }
}
