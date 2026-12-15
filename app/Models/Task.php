<?php

namespace App\Models;

use App\Casts\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $title
 * @property string $status
 * @property string|null $repeat_rule
 * @property CarbonImmutable|null $due_at
 * @property CarbonImmutable|null $remind_at
 *
 * Input is validated by Actions, so the model is unguarded.
 */
#[Unguarded]
class Task extends Model
{
    use HasUlids, SoftDeletes;

    public const RULE = '/^FREQ=(DAILY|WEEKLY|MONTHLY|YEARLY)(;INTERVAL=(\d{1,3}))?$/';

    protected function casts(): array
    {
        return ['due_at' => LocalDateTime::class, 'remind_at' => LocalDateTime::class, 'completed_at' => LocalDateTime::class];
    }

    /**
     * Moves a repeating task to its next occurrence after now (reminder keeps its offset). Mirrored in tasks_repo.dart.
     * ponytail: RRULE subset (FREQ + INTERVAL); add BYDAY etc. when a real task needs it.
     */
    public function advance(): void
    {
        if (! preg_match(self::RULE, (string) $this->repeat_rule, $m)) {
            return;
        }
        $interval = (int) ($m[3] ?? 1) ?: 1;
        $due = $this->due_at ?? now();
        $offset = $this->remind_at?->diffInSeconds($due, false);

        do {
            $due = match ($m[1]) {
                'DAILY' => $due->copy()->addDays($interval),
                'WEEKLY' => $due->copy()->addWeeks($interval),
                'MONTHLY' => $due->copy()->addMonthsNoOverflow($interval),
                default => $due->copy()->addYears($interval),
            };
        } while ($due->lte(now()));

        $this->due_at = $due;
        $this->remind_at = $offset === null ? null : $due->copy()->subSeconds((int) $offset);
        $this->save();
    }
}
