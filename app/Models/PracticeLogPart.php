<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class PracticeLogPart extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['planned_minutes' => 'integer', 'actual_minutes' => 'integer'];
    }

    protected $table = 'practice_log_parts';
}
