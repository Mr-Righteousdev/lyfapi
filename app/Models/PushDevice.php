<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** @property string $token */
#[Unguarded]
class PushDevice extends Model {}
