<?php

namespace App\Models;

use App\Casts\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * A live guided (or free) practice session. Every transition is mirrored in the app's practice_repo.dart,
 * so the player works offline and both sides agree. Transitions take the time they happened (`at`),
 * because the phone may push them later.
 *
 * @property list<array<string, mixed>> $parts [{name, planned_seconds, actual_seconds}]
 * @property int $current
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $part_started_at
 * @property CarbonImmutable|null $paused_at
 * @property string $status
 * @property string|null $routine_id
 */
#[Unguarded]
class PracticeSession extends Model
{
    use HasUlids, SoftDeletes;

    /** Parts shorter than this are dropped from the log. */
    public const MIN_PART_SECONDS = 30;

    protected function casts(): array
    {
        return [
            'parts' => 'array',
            'current' => 'integer',
            'started_at' => LocalDateTime::class,
            'part_started_at' => LocalDateTime::class,
            'paused_at' => LocalDateTime::class,
        ];
    }

    /**
     * @param  array<string, mixed>  $input  id?, started_at?
     * @param  array<int, array{name: string, planned_seconds: int}>  $parts
     */
    public static function start(array $input, ?string $routineId, array $parts): self
    {
        if (self::where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['id' => 'A practice session is already running; end it first.']);
        }

        $at = $input['started_at'] ?? now();

        return self::create([
            'id' => $input['id'] ?? null,
            'routine_id' => $routineId,
            'parts' => array_map(fn (array $p) => [...$p, 'actual_seconds' => 0], array_values($parts)),
            'started_at' => $at,
            'part_started_at' => $at,
        ]);
    }

    /** Seconds spent in the current part, not counting pauses. */
    public function elapsed(?CarbonImmutable $at = null): int
    {
        return max(0, (int) $this->part_started_at->diffInSeconds($this->paused_at ?? $at ?? now()));
    }

    /** On the last part, Next does nothing (the player shows End instead). */
    public function next(?CarbonImmutable $at = null): void
    {
        if ($this->current >= count($this->parts) - 1) {
            return;
        }

        $this->parts = $this->withElapsed($at);
        $this->current++;
        $this->part_started_at = $this->paused_at ?? $at ?? now();
        $this->save();
    }

    public function extend(int $minutes): void
    {
        $parts = $this->parts;
        $parts[$this->current]['planned_seconds'] += $minutes * 60;
        $this->parts = $parts;
        $this->save();
    }

    public function pause(?CarbonImmutable $at = null): void
    {
        $this->paused_at ??= $at ?? now();
        $this->save();
    }

    public function resume(?CarbonImmutable $at = null): void
    {
        if ($this->paused_at !== null) {
            $this->part_started_at = $this->part_started_at->addSeconds((int) $this->paused_at->diffInSeconds($at ?? now()));
            $this->paused_at = null;
            $this->save();
        }
    }

    /** @return list<array<string, mixed>> parts as they'd be logged right now (short ones dropped) */
    public function finalParts(?CarbonImmutable $at = null): array
    {
        return array_values(array_filter($this->withElapsed($at), fn (array $p) => $p['actual_seconds'] >= self::MIN_PART_SECONDS));
    }

    /** @return list<array<string, mixed>> */
    private function withElapsed(?CarbonImmutable $at): array
    {
        $parts = $this->parts;
        $parts[$this->current]['actual_seconds'] += $this->elapsed($at);

        return $parts;
    }
}
