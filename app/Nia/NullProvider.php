<?php

namespace App\Nia;

class NullProvider implements ModelProvider
{
    public function chat(array $messages, array $tools): array
    {
        throw new NotConnected;
    }
}
