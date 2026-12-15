<?php

use App\Actions\AddAccount;
use App\Actions\AddListItems;
use App\Actions\AddPerson;
use App\Actions\CreateList;
use App\Actions\DuplicateList;
use App\Actions\FinishShopping;
use App\Actions\MonthSummary;
use App\Actions\ReorderItems;
use App\Actions\TickItem;
use App\Models\Iou;
use App\Models\ItemList;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');
    $this->cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash', 'balance' => 100_000]);
    $this->mumsMoney = app(AddAccount::class)->run(['name' => "Mum's money", 'type' => 'held', 'balance' => 50_000]);
    $this->mum = app(AddPerson::class)->run(['name' => 'Mum']);
});

function shoppingList(): ItemList
{
    $list = app(CreateList::class)->run(['title' => 'Groceries', 'type' => 'shopping']);
    $items = app(AddListItems::class)->run(['list_id' => $list->id, 'items' => [
        ['text' => 'Sugar', 'quantity' => 2, 'unit_price' => 5_000],
        ['text' => 'Soap', 'unit_price' => 3_000],
        ['text' => 'Bread', 'unit_price' => 4_000],
    ]])['items'];
    app(TickItem::class)->run(['id' => $items[0]->id]);
    app(TickItem::class)->run(['id' => $items[1]->id]);

    return $list; // ticked total 13,000
}

it('mine: a personal expense from the ticked total', function () {
    $list = shoppingList();
    $result = app(FinishShopping::class)->run(['id' => $list->id, 'mode' => 'mine', 'account_id' => $this->cash->id]);

    expect($result['transaction']->amount)->toBe(13_000)
        ->and($result['transaction']->source)->toBe('shopping_list')
        ->and(app(MonthSummary::class)->run([])['spent'])->toBe(13_000)
        ->and($list->fresh())->archived->toBeTrue()->last_mode->toBe('mine');
});

it('mine_owed: lent + IOU, not my spending', function () {
    $result = app(FinishShopping::class)->run(['id' => shoppingList()->id, 'mode' => 'mine_owed', 'account_id' => $this->cash->id, 'person_id' => $this->mum->id]);

    expect($result['iou'])->toBeInstanceOf(Iou::class)
        ->and($result['iou']->amount)->toBe(13_000)
        ->and(app(MonthSummary::class)->run([])['spent'])->toBe(0)
        ->and($this->cash->fresh()->balance)->toBe(87_000);
});

it('held_account: spends her money, shows change to return, never in my totals or budgets', function () {
    $result = app(FinishShopping::class)->run(['id' => shoppingList()->id, 'mode' => 'held_account', 'account_id' => $this->mumsMoney->id, 'amount' => 14_500]);

    expect($result['change_to_return'])->toBe(35_500)
        ->and(app(MonthSummary::class)->run([]))->spent->toBe(0)->categories->toHaveCount(0);

    expect(fn () => app(FinishShopping::class)->run(['id' => shoppingList()->id, 'mode' => 'held_account', 'account_id' => $this->cash->id]))
        ->toThrow(ValidationException::class);
});

it('none: just archives', function () {
    $result = app(FinishShopping::class)->run(['id' => shoppingList()->id, 'mode' => 'none']);

    expect($result['transaction'])->toBeNull()->and($result['list']->archived)->toBeTrue();
});

it('reorders and duplicates as a template (unticked, client ids kept)', function () {
    $list = app(CreateList::class)->run(['title' => 'Songs', 'date' => '2026-12-14']);
    [$a, $b] = app(AddListItems::class)->run(['list_id' => $list->id, 'items' => [['text' => 'Gloria'], ['text' => 'Sanctus']]])['items'];
    app(TickItem::class)->run(['id' => $a->id]);
    app(ReorderItems::class)->run(['list_id' => $list->id, 'ids' => [$b->id, $a->id]]);

    $ids = [strtolower((string) Str::ulid()), strtolower((string) Str::ulid())];
    $copy = app(DuplicateList::class)->run(['id' => $list->id, 'date' => '2026-12-21', 'item_ids' => $ids]);

    expect($copy->items->pluck('text')->all())->toBe(['Sanctus', 'Gloria'])
        ->and($copy->items->pluck('id')->all())->toBe($ids)
        ->and($copy->items->pluck('checked')->unique()->all())->toBe([false])
        ->and($copy->toArray()['date'])->toBe('2026-12-21');
});
