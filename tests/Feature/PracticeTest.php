<?php

use App\Actions\AddBlock;
use App\Actions\CreateRoutine;
use App\Actions\CreateSchedule;
use App\Actions\EditRoutine;
use App\Actions\EndSession;
use App\Actions\ExtendPart;
use App\Actions\NextPart;
use App\Actions\PauseSession;
use App\Actions\PracticeStats;
use App\Actions\ResumeSession;
use App\Actions\StartPractice;
use App\Actions\StartRoutineSession;
use App\Actions\TodayTimeline;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 18:00:00'); // a Tuesday
    $this->routine = app(CreateRoutine::class)->run(['name' => 'Evening routine', 'parts' => [
        ['name' => 'Scales', 'minutes' => 15], ['name' => 'Chords', 'minutes' => 20], ['name' => 'Sight-reading', 'minutes' => 15],
    ]]);
});

it("returns today's blocks in time order", function () {
    $choir = app(CreateSchedule::class)->run(['name' => 'Choir']);
    app(AddBlock::class)->run(['schedule_id' => $choir->id, 'title' => 'Practice', 'weekday' => 2, 'start_time' => '17:00', 'end_time' => '18:00']);
    app(AddBlock::class)->run(['schedule_id' => $choir->id, 'title' => 'Early', 'weekday' => 2, 'start_time' => '07:00', 'end_time' => '08:00']);
    app(AddBlock::class)->run(['schedule_id' => $choir->id, 'title' => 'Other day', 'weekday' => 3, 'start_time' => '07:00', 'end_time' => '08:00']);

    expect(collect(app(TodayTimeline::class)->run([])['blocks'])->pluck('title')->all())->toBe(['Early', 'Practice']);
});

it('does not count pause time, logs partial minutes when ending mid-part, drops parts under 30s', function () {
    app(StartRoutineSession::class)->run(['routine_name' => 'evening']);

    $this->travel(16)->minutes();
    app(PauseSession::class)->run([]);
    $this->travel(10)->minutes(); // paused: not counted
    app(ResumeSession::class)->run([]);
    $this->travel(1)->minutes();
    app(NextPart::class)->run([]); // Scales: 17 min
    $this->travel(20)->seconds();
    app(NextPart::class)->run([]); // Chords: 20 s, dropped
    app(ExtendPart::class)->run(['minutes' => 5]);
    $this->travel(7)->minutes();

    $log = app(EndSession::class)->run(['rating' => 4])['log']; // Sight-reading: 7 min, partial

    expect($log->parts->map(fn ($p) => [$p->part_name, $p->planned_minutes, $p->actual_minutes])->all())
        ->toBe([['Scales', 15, 17], ['Sight-reading', 20, 7]])
        ->and($log->duration_minutes)->toBe(24)
        ->and($log->rating)->toBe(4);
});

it('applies offline transitions at the time they happened', function () {
    $session = app(StartRoutineSession::class)->run(['routine_id' => $this->routine->id, 'started_at' => '2026-12-15T14:00:00Z']); // 17:00 local
    app(NextPart::class)->run(['id' => $session->id, 'at' => '2026-12-15T14:15:00Z']);

    $log = app(EndSession::class)->run(['id' => $session->id, 'at' => '2026-12-15T14:35:00Z'])['log'];

    expect($log->parts->pluck('actual_minutes')->all())->toBe([15, 20]);
});

it('allows one session at a time and tracks streak, week minutes and minutes per part', function () {
    foreach ([2, 1, 0] as $daysAgo) {
        $this->travelTo(now()->startOfDay()->subDays($daysAgo)->setTime(18, 0));
        app(StartPractice::class)->run(['what' => 'Hymns']);
        expect(fn () => app(StartPractice::class)->run([]))->toThrow(ValidationException::class);
        $this->travel(30)->minutes();
        app(EndSession::class)->run([]);
        $this->travelTo('2026-12-15 18:00:00');
    }

    expect(app(PracticeStats::class)->run([]))
        ->streak->toBe(3)
        ->minutes_this_week->toBe(60) // Mon + Tue
        ->by_part_7_days->toEqual(collect([['part' => 'Hymns', 'minutes' => 90]]));
});

it('edits a routine: keeps, reorders, adds and removes parts', function () {
    [$scales, $chords] = $this->routine->parts;
    $edited = app(EditRoutine::class)->run(['id' => $this->routine->id, 'parts' => [
        ['id' => $chords->id, 'name' => 'Chords', 'minutes' => 25], ['id' => $scales->id, 'name' => 'Scales', 'minutes' => 10], ['name' => 'Pieces', 'minutes' => 20],
    ]]);

    expect($edited->parts->map(fn ($p) => [$p->name, $p->minutes])->all())->toBe([['Chords', 25], ['Scales', 10], ['Pieces', 20]])
        ->and($edited->parts[0]->id)->toBe($chords->id);
});
