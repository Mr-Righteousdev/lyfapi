<?php

namespace App\Nia;

use RuntimeException;

class NotConnected extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(config('lifeos.assistant_name')." isn't connected yet.");
    }
}
