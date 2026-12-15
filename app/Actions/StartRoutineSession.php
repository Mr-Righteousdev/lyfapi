<?php

namespace App\Actions;

use App\Models\PracticeRoutine;
use App\Models\PracticeSession;
use App\Models\RoutinePart;
use Illuminate\Validation\ValidationException;

class StartRoutineSession extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:practice_sessions,id'],
            'routine_id' => ['nullable', 'string', 'required_without:routine_name'],
            'routine_name' => ['nullable', 'string'],
            'started_at' => ['nullable', 'date'],
        ];
    }

    public function descriptions(): array
    {
        return ['routine_name' => 'Alternative to routine_id, e.g. "evening"', 'started_at' => 'Set by the phone when started offline'];
    }

    public function handle(array $input): mixed
    {
        $routine = PracticeRoutine::with('parts')
            ->when($input['routine_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->when($input['routine_name'] ?? null, fn ($q, $name) => $q->where('name', 'like', "%{$name}%"))
            ->first() ?? throw ValidationException::withMessages(['routine_id' => 'No routine like that.']);

        return PracticeSession::start($input, $routine->id, $routine->parts->map(fn (RoutinePart $p) => ['name' => $p->name, 'planned_seconds' => $p->minutes * 60])->all());
    }

    public function toolDescription(): string
    {
        return 'Start a guided practice routine (counts down each part).';
    }
}
