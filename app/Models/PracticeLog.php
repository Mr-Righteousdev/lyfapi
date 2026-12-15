<?php

namespace App\Models;

use App\Casts\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property CarbonImmutable $started_at */
#[Unguarded]
class PracticeLog extends Model
{
    use HasUlids, SoftDeletes;

    protected function casts(): array
    {
        return ['started_at' => LocalDateTime::class, 'duration_minutes' => 'integer', 'rating' => 'integer'];
    }

    /** @return HasMany<PracticeLogPart, $this> */
    public function parts(): HasMany
    {
        return $this->hasMany(PracticeLogPart::class);
    }
}
