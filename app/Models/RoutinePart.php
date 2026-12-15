<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class RoutinePart extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['minutes' => 'integer', 'position' => 'integer'];
    }

    protected $table = 'routine_parts';
}
