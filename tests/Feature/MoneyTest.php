<?php

use App\Actions\Action;
use App\Actions\AddAccount;
use App\Actions\AddExpense;
use App\Actions\AddIncome;
use App\Actions\DeleteTransaction;
use App\Actions\EditTransaction;
use App\Actions\ListTransactions;
use App\Actions\MonthSummary;
use App\Actions\SetBudget;
use App\Mcp\Servers\LifeServer;
use App\Mcp\Tools\ActionTool;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 12:00:00');
    $this->cash = app(AddAccount::class)->run(['name' => 'Cash', 'type' => 'cash', 'balance' => 100_000]);
    $this->mum = app(AddAccount::class)->run(['name' => "Mum's money", 'type' => 'held', 'balance' => 50_000]);
    $this->food = Category::create(['name' => 'Food']);
    $this->transport = Category::create(['name' => 'Transport']);
});

function balance(Account $account): int
{
    return $account->fresh()->balance;
}

it('creates held accounts that do not count as mine', function () {
    expect($this->cash->counts_as_mine)->toBeTrue()
        ->and($this->mum->counts_as_mine)->toBeFalse();
});

it('adds expenses and income, moving the balance', function () {
    $id = strtolower((string) Str::ulid());
    $lunch = app(AddExpense::class)->run(['id' => $id, 'account_id' => $this->cash->id, 'category_id' => $this->food->id, 'amount' => 15_000, 'note' => 'Lunch']);
    app(AddIncome::class)->run(['account_id' => $this->cash->id, 'amount' => 40_000]);

    expect($lunch->id)->toBe($id)
        ->and($lunch->type)->toBe('expense')
        ->and($lunch->source)->toBe('manual')
        ->and(balance($this->cash))->toBe(125_000);
});

it('rejects bad expenses', function (array $input) {
    app(AddExpense::class)->run([...['account_id' => $this->cash->id, 'amount' => 1000], ...$input]);
})->throws(ValidationException::class)->with([
    'zero amount' => [['amount' => 0]],
    'decimal amount' => [['amount' => 10.5]],
    'unknown account' => [['account_id' => 'nope']],
]);

it('dedupes MoMo SMS by external_ref', function () {
    $sms = ['account_id' => $this->cash->id, 'amount' => 5000, 'source' => 'sms', 'external_ref' => 'MP123'];
    app(AddExpense::class)->run($sms);

    expect(fn () => app(AddExpense::class)->run($sms))->toThrow(ValidationException::class)
        ->and(balance($this->cash))->toBe(95_000);
});

it('edits a transaction, moving it between accounts', function () {
    $t = app(AddExpense::class)->run(['account_id' => $this->cash->id, 'amount' => 10_000]);

    app(EditTransaction::class)->run(['id' => $t->id, 'amount' => 12_000, 'account_id' => $this->mum->id]);

    expect(balance($this->cash))->toBe(100_000)
        ->and(balance($this->mum))->toBe(38_000)
        ->and($t->fresh()->amount)->toBe(12_000);
});

it('soft-deletes a transaction and restores the balance', function () {
    $t = app(AddExpense::class)->run(['account_id' => $this->cash->id, 'amount' => 10_000]);

    app(DeleteTransaction::class)->run(['id' => $t->id]);

    expect(balance($this->cash))->toBe(100_000)
        ->and(Transaction::withTrashed()->find($t->id)->trashed())->toBeTrue()
        ->and(fn () => app(DeleteTransaction::class)->run(['id' => $t->id]))->toThrow(ValidationException::class);
});

it('marks edits and deletes as needing confirmation', function () {
    expect(app(EditTransaction::class)->requiresConfirmation)->toBeTrue()
        ->and(app(DeleteTransaction::class)->requiresConfirmation)->toBeTrue()
        ->and(app(AddExpense::class)->requiresConfirmation)->toBeFalse();
});

it('lists transactions with filters, newest first', function () {
    $add = fn (array $in) => app(AddExpense::class)->run(['account_id' => $this->cash->id, 'amount' => 1000, ...$in]);
    $add(['note' => 'Boda to town', 'category_id' => $this->transport->id, 'occurred_at' => '2026-12-01 08:00']);
    $add(['note' => 'Rolex', 'category_id' => $this->food->id, 'occurred_at' => '2026-12-10 13:00']);
    $add(['note' => 'Matooke', 'category_id' => $this->food->id, 'occurred_at' => '2026-11-20 18:00']);

    $list = fn (array $filters) => collect(app(ListTransactions::class)->run($filters)['transactions'])->pluck('note')->all();

    expect($list([]))->toBe(['Rolex', 'Boda to town', 'Matooke'])
        ->and($list(['category_id' => $this->food->id]))->toBe(['Rolex', 'Matooke'])
        ->and($list(['from' => '2026-12-01', 'to' => '2026-12-31']))->toBe(['Rolex', 'Boda to town'])
        ->and($list(['search' => 'boda']))->toBe(['Boda to town'])
        ->and($list(['limit' => 1]))->toBe(['Rolex']);
});

it('summarises the month: only my money, spend vs budget', function () {
    app(SetBudget::class)->run(['category_id' => $this->food->id, 'monthly_budget' => 200_000]);
    $add = fn (string $class, array $in) => app($class)->run(['account_id' => $this->cash->id, ...$in]);

    $add(AddExpense::class, ['amount' => 15_000, 'category_id' => $this->food->id]);
    $add(AddExpense::class, ['amount' => 3_000]); // uncategorised
    $add(AddExpense::class, ['amount' => 9_000, 'category_id' => $this->food->id, 'occurred_at' => '2026-11-30 23:59']); // last month
    $add(AddIncome::class, ['amount' => 500_000]);
    $add(AddExpense::class, ['amount' => 20_000, 'category_id' => $this->food->id, 'account_id' => $this->mum->id]); // Mum's money

    $summary = app(MonthSummary::class)->run([]);

    expect($summary)->toMatchArray(['month' => '2026-12', 'spent' => 18_000, 'uncategorised' => 3_000, 'income' => 500_000])
        ->and($summary['categories']->all())->toBe([
            ['category_id' => $this->food->id, 'name' => 'Food', 'spent' => 15_000, 'budget' => 200_000],
        ])
        ->and(app(MonthSummary::class)->run(['month' => '2026-11'])['spent'])->toBe(9_000);
});

it('stores UTC times from the phone as Kampala time', function () {
    $t = app(AddExpense::class)->run(['account_id' => $this->cash->id, 'amount' => 1000, 'occurred_at' => '2026-11-30T22:30:00.000Z']);

    // 22:30 UTC on 30 Nov is 01:30 on 1 Dec in Kampala, so it belongs to December.
    expect($t->fresh()->occurred_at->format('Y-m-d H:i'))->toBe('2026-12-01 01:30')
        ->and($t->fresh()->toArray()['occurred_at'])->toBe('2026-11-30T22:30:00.000000Z')
        ->and(app(MonthSummary::class)->run(['month' => '2026-12'])['spent'])->toBe(1000);
});

it('handles February from the 31st (no month overflow)', function () {
    $this->travelTo('2027-03-31 10:00:00');

    expect(app(MonthSummary::class)->run(['month' => '2027-02'])['month'])->toBe('2027-02');
});

it('sets and clears a budget', function () {
    app(SetBudget::class)->run(['category_id' => $this->food->id, 'monthly_budget' => 50_000]);
    expect($this->food->fresh()->monthly_budget)->toBe(50_000);

    app(SetBudget::class)->run(['category_id' => $this->food->id, 'monthly_budget' => null]);
    expect($this->food->fresh()->monthly_budget)->toBeNull();
});

it('rolls back the whole action when anything fails', function () {
    $failsHalfway = new class extends Action
    {
        public function rules(): array
        {
            return [];
        }

        public function handle(array $input): mixed
        {
            Category::create(['name' => 'Half-written']);

            throw new RuntimeException('boom');
        }

        public function toolDescription(): string
        {
            return '';
        }
    };

    expect(fn () => $failsHalfway->run([]))->toThrow(RuntimeException::class)
        ->and(Category::where('name', 'Half-written')->exists())->toBeFalse();
});

it('exposes money actions to Nia with enums and hints', function () {
    $tool = (new ActionTool(app(AddAccount::class)))->toArray();

    expect($tool['inputSchema']['properties']['type']['enum'])->toBe(['cash', 'momo_mtn', 'momo_airtel', 'bank', 'held'])
        ->and($tool['inputSchema']['properties']['type']['description'])->toContain('held');

    LifeServer::tool(new ActionTool(app(AddExpense::class)), ['account_id' => $this->cash->id, 'amount' => 2000, 'source' => 'nia'])
        ->assertOk()
        ->assertStructuredContent(fn ($json) => $json->where('amount', 2000)->where('type', 'expense')->etc());

    LifeServer::tool(new ActionTool(app(ListTransactions::class)), [])
        ->assertOk()->assertStructuredContentCount(1, 'transactions');
});

it('runs over REST and syncs to the phone', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/actions/add-expense', ['account_id' => $this->cash->id, 'amount' => 7000])
        ->assertOk()->assertJsonPath('data.amount', 7000);

    $changes = $this->getJson('/api/sync/pull')->assertOk()->json('changes');

    expect($changes)->toHaveKeys(['accounts', 'categories', 'transactions'])
        ->and($changes['transactions'][0]['amount'])->toBe(7000);
});
