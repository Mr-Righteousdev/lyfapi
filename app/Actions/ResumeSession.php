<?php

namespace App\Actions;

use Illuminate\Support\Facades\Date;

class ResumeSession extends SessionAction
{
    public function rules(): array
    {
        return [...parent::rules(), 'at' => ['nullable', 'date']];
    }

    public function descriptions(): array
    {
        return ['at' => 'When it happened; set by the phone when offline'];
    }

    public function handle(array $input): mixed
    {
        $session = $this->session($input);
        $session->resume(isset($input['at']) ? Date::parse($input['at']) : null);

        return $session;
    }

    public function toolDescription(): string
    {
        return 'Resume a paused practice session.';
    }
}
