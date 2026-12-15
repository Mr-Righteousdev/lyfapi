<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Server-side history only; the phone reads `ious.paid`. */
#[Unguarded]
class IouPayment extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_on' => 'date:Y-m-d'];
    }
}
