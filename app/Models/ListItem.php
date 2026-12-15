<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int|null $quantity
 * @property int|null $unit_price
 * @property string $text
 */
#[Unguarded]
class ListItem extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['checked' => 'boolean', 'position' => 'integer', 'quantity' => 'integer', 'unit_price' => 'integer'];
    }
}
