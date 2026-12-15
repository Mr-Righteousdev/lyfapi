<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class RentPayment extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['amount_paid' => 'integer', 'paid_on' => 'date:Y-m-d'];
    }

    protected $table = 'rent_payments';
}
