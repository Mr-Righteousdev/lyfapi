<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property string $name */
#[Unguarded]
class PracticeRoutine extends Model
{
    use HasUlids, SoftDeletes;

    /** @return HasMany<RoutinePart, $this> */
    public function parts(): HasMany
    {
        return $this->hasMany(RoutinePart::class, 'routine_id')->orderBy('position');
    }
}
