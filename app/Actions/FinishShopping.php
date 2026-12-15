<?php

namespace App\Actions;

use App\Models\Account;
use App\Models\ItemList;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "Done shopping": whose money paid?
 *  - mine: a personal expense (source shopping_list)
 *  - mine_owed: lent from my account + an IOU for the person
 *  - held_account: spent from someone else's money I hold; never my spending
 *  - none: just archive
 * The list remembers the choice for next time.
 */
class FinishShopping extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'mode' => ['required', 'in:mine,mine_owed,held_account,none'],
            'account_id' => ['required_unless:mode,none', 'nullable', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'person_id' => ['required_if:mode,mine_owed', 'nullable', 'string', Rule::exists('people', 'id')->withoutTrashed()],
            'amount' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'transaction_id' => ['sometimes', 'ulid', 'unique:transactions,id'],
            'iou_id' => ['sometimes', 'ulid', 'unique:ious,id'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'mode' => 'mine = my spending; mine_owed = I paid but the person pays me back; held_account = paid with their money I hold; none = just archive',
            'account_id' => 'For held_account, the held account',
            'amount' => "Whole UGX; defaults to the ticked items' total",
            'transaction_id' => 'Optional ULID for the transaction this creates',
            'iou_id' => 'Optional ULID for the IOU (mine_owed)',
        ];
    }

    public function handle(array $input): mixed
    {
        $list = ItemList::whereKey($input['id'])->firstOrFail();
        $mode = $input['mode'];
        $amount = $input['amount'] ?? $list->checkedTotal();
        $result = ['transaction' => null, 'iou' => null, 'change_to_return' => null];

        if ($mode !== 'none' && $amount < 1) {
            throw ValidationException::withMessages(['amount' => 'How much was it? Add prices or enter the total.']);
        }

        $account = $mode === 'none' ? null : Account::whereKey($input['account_id'])->firstOrFail();

        if ($mode === 'held_account' && $account->type !== 'held') {
            throw ValidationException::withMessages(['account_id' => "Pick the account holding the other person's money."]);
        }

        if ($mode === 'mine' || $mode === 'held_account') {
            $result['transaction'] = app(AddExpense::class)->run(array_filter([
                'id' => $input['transaction_id'] ?? null,
                'account_id' => $input['account_id'],
                'category_id' => $input['category_id'] ?? null,
                'amount' => $amount,
                'note' => $list->title,
                'source' => 'shopping_list',
            ], fn ($v) => $v !== null));
        }

        if ($mode === 'mine_owed') {
            $result['iou'] = app(RecordIou::class)->run(array_filter([
                'id' => $input['iou_id'] ?? null,
                'person_id' => $input['person_id'],
                'direction' => 'they_owe_me',
                'amount' => $amount,
                'reason' => $list->title,
                'account_id' => $input['account_id'],
                'transaction_id' => $input['transaction_id'] ?? null,
            ], fn ($v) => $v !== null));
        }

        if ($mode === 'held_account') {
            $result['change_to_return'] = $account->fresh()?->balance;
        }

        $list->update([
            'archived' => true,
            'last_mode' => $mode,
            'paid_from' => $input['account_id'] ?? $list->paid_from,
            'person_id' => $input['person_id'] ?? $list->person_id,
        ]);

        return ['list' => $list, ...$result];
    }

    public function toolDescription(): string
    {
        return 'Finish a shopping list: record what it cost against the right money (mine, mine but owed back, held money, or not at all) and archive it.';
    }
}
