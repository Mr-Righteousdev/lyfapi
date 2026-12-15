<?php

namespace App\Actions;

use App\Models\PracticeSession;

/** Free practice: one open-ended part. */
class StartPractice extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:practice_sessions,id'],
            'what' => ['nullable', 'string', 'max:100'],
            'started_at' => ['nullable', 'date'],
        ];
    }

    public function handle(array $input): mixed
    {
        return PracticeSession::start($input, null, [['name' => $input['what'] ?? 'Free practice', 'planned_seconds' => 0]]);
    }

    public function toolDescription(): string
    {
        return 'Start a free (untimed) piano practice session.';
    }
}
