<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class UtilityBill extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    protected $table = 'utility_bills';
}
