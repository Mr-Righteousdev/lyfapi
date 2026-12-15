<?php

use App\Actions\AddAccount;
use App\Actions\CaptureText;
use App\Actions\CompleteTask;
use App\Actions\ConvertCapture;
use App\Actions\CreateList;
use App\Actions\CreateTask;
use App\Actions\ListTasks;
use App\Actions\SnoozeTask;
use App\Models\ListItem;
use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => $this->travelTo('2026-12-15 10:00:00'));

it('completes one-off tasks and moves repeating ones (keeping the reminder offset)', function () {
    $once = app(CreateTask::class)->run(['title' => 'Call landlord']);
    $weekly = app(CreateTask::class)->run([
        'title' => 'Water plants', 'repeat_rule' => 'FREQ=WEEKLY',
        'due_at' => '2026-12-01T15:00:00Z', 'remind_at' => '2026-12-01T14:30:00Z',
    ]);

    app(CompleteTask::class)->run(['id' => $once->id]);
    app(CompleteTask::class)->run(['id' => $weekly->id]);

    $weekly->refresh();
    expect($once->fresh()->status)->toBe('done')
        ->and($weekly->status)->toBe('open')
        ->and($weekly->due_at->format('Y-m-d H:i'))->toBe('2026-12-15 18:00') // 15:00Z = 18:00 Kampala; first occurrence after now
        ->and($weekly->remind_at->format('H:i'))->toBe('17:30');
});

it('rejects RRULEs it cannot handle', function () {
    app(CreateTask::class)->run(['title' => 'x', 'repeat_rule' => 'FREQ=WEEKLY;BYDAY=MO']);
})->throws(ValidationException::class);

it('lists today (with overdue), upcoming and from-mum', function () {
    app(CreateTask::class)->run(['title' => 'Overdue', 'due_at' => '2026-12-14 09:00']);
    app(CreateTask::class)->run(['title' => 'Today', 'due_at' => '2026-12-15 20:00']);
    app(CreateTask::class)->run(['title' => 'Later', 'due_at' => '2026-12-20 09:00', 'source' => 'mum']);

    $titles = fn (string $filter) => collect(app(ListTasks::class)->run(['filter' => $filter])['tasks'])->pluck('title')->all();

    expect($titles('today'))->toBe(['Overdue', 'Today'])
        ->and($titles('upcoming'))->toBe(['Later'])
        ->and($titles('mum'))->toBe(['Later']);
});

it('snoozes', function () {
    $task = app(CreateTask::class)->run(['title' => 'x']);
    app(SnoozeTask::class)->run(['id' => $task->id, 'minutes' => 30]);

    expect($task->fresh()->remind_at->format('H:i'))->toBe('10:30');
});

it('converts captures to tasks, expenses and list items, once', function () {
    $cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash']);
    $list = app(CreateList::class)->run(['title' => 'Groceries', 'type' => 'shopping']);
    $capture = fn (string $text) => app(CaptureText::class)->run(['raw_text' => $text, 'origin' => 'share_sheet']);

    $a = $capture('Mum: buy gas');
    $result = app(ConvertCapture::class)->run(['id' => $a->id, 'to' => 'task', 'from_mum' => true]);
    expect($result['record']->source)->toBe('mum')->and($result['capture']->status)->toBe('converted');

    app(ConvertCapture::class)->run(['id' => $capture('boda')->id, 'to' => 'expense', 'account_id' => $cash->id, 'amount' => 3000]);
    app(ConvertCapture::class)->run(['id' => $capture('sugar')->id, 'to' => 'list_item', 'list_id' => $list->id]);
    $d = $capture('spam');
    app(ConvertCapture::class)->run(['id' => $d->id, 'to' => 'dismiss']);

    expect(Transaction::first()->note)->toBe('boda')
        ->and(ListItem::first()->text)->toBe('sugar')
        ->and($d->fresh()->status)->toBe('dismissed')
        ->and(fn () => app(ConvertCapture::class)->run(['id' => $a->id, 'to' => 'dismiss']))->toThrow(ValidationException::class);
});
