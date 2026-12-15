<?php

namespace App\Actions;

use Illuminate\Support\Facades\Date;

class NextPart extends SessionAction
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
        $session->next(isset($input['at']) ? Date::parse($input['at']) : null);

        return $session;
    }

    public function toolDescription(): string
    {
        return 'Finish the current part of the running practice session and move to the next.';
    }
}
