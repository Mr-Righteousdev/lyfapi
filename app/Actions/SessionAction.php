<?php

namespace App\Actions;

use App\Models\PracticeSession;
use Illuminate\Validation\ValidationException;

/** Base for actions on the live practice session; `id` defaults to the active one (handy for Nia). */
abstract class SessionAction extends Action
{
    public function rules(): array
    {
        return ['id' => ['nullable', 'string']];
    }

    /** @param array<string, mixed> $input */
    protected function session(array $input): PracticeSession
    {
        $session = PracticeSession::where('status', 'active')
            ->when($input['id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->latest('started_at')->first();

        return $session ?? throw ValidationException::withMessages(['id' => 'No practice session is running.']);
    }
}
