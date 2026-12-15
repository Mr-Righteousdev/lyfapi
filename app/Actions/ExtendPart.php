<?php

namespace App\Actions;

class ExtendPart extends SessionAction
{
    public function rules(): array
    {
        return [...parent::rules(), 'minutes' => ['nullable', 'integer', 'min:1', 'max:60']];
    }

    public function descriptions(): array
    {
        return ['minutes' => 'Default 5'];
    }

    public function handle(array $input): mixed
    {
        $session = $this->session($input);
        $session->extend($input['minutes'] ?? 5);

        return $session;
    }

    public function toolDescription(): string
    {
        return 'Add minutes to the current part of the running practice session.';
    }
}
