<?php

namespace App\Actions;

use App\Models\PracticeLog;
use Illuminate\Support\Facades\Date;

/** Ends the live session and writes its log (parts under 30 s are dropped; nothing is logged if none remain). */
class EndSession extends SessionAction
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'at' => ['nullable', 'date'],
            'log_id' => ['sometimes', 'ulid', 'unique:practice_logs,id'],
            'what_practiced' => ['nullable', 'string', 'max:255'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    public function descriptions(): array
    {
        return ['log_id' => 'Optional ULID for the practice log', 'rating' => '1–5, how it went', 'at' => 'When it ended; set by the phone when offline'];
    }

    public function handle(array $input): mixed
    {
        $session = $this->session($input);
        $parts = $session->finalParts(isset($input['at']) ? Date::parse($input['at']) : null);
        $log = null;

        if ($parts !== []) {
            $minutes = fn (int $seconds) => max(1, (int) round($seconds / 60));
            $log = PracticeLog::create([
                'id' => $input['log_id'] ?? null,
                'routine_id' => $session->routine_id,
                'started_at' => $session->started_at,
                'duration_minutes' => $minutes((int) array_sum(array_column($parts, 'actual_seconds'))),
                'what_practiced' => $input['what_practiced'] ?? implode(', ', array_column($parts, 'name')),
                'rating' => $input['rating'] ?? null,
            ]);

            foreach ($parts as $part) {
                $log->parts()->create([
                    'part_name' => $part['name'],
                    'planned_minutes' => intdiv((int) $part['planned_seconds'], 60),
                    'actual_minutes' => $minutes((int) $part['actual_seconds']),
                ]);
            }
        }

        $session->update(['status' => 'ended', 'practice_log_id' => $log?->id]);

        return ['session' => $session, 'log' => $log?->load('parts')];
    }

    public function toolDescription(): string
    {
        return 'End the running practice session and log it, optionally with what was practised and a 1–5 rating.';
    }
}
