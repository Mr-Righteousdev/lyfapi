<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $raw_text
 * @property string $status
 */
#[Unguarded]
class Capture extends Model
{
    use HasUlids, SoftDeletes;
}
