<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Input is validated by Actions, so the model is unguarded. */
#[Unguarded]
class Account extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['balance' => 'integer', 'counts_as_mine' => 'boolean'];
    }
}
