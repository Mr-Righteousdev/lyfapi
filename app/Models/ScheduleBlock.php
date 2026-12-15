<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class ScheduleBlock extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'remind_minutes_before' => 'integer'];
    }

    protected $table = 'schedule_blocks';
}
