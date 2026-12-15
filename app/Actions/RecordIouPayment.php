<?php

namespace App\Actions;

use App\Models\Iou;
use App\Models\IouPayment;
use App\Models\Person;
use App\Models\Transaction;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** One payment can settle several IOUs, oldest first. Mirrored in the app's people_repo.dart (allocatePayment). */
class RecordIouPayment extends Action
{
    public function rules(): array
    {
        return [
            'person_id' => ['required', 'string', Rule::exists('people', 'id')->withoutTrashed()],
            'amount' => ['required', 'integer', 'min:1'],
            'direction' => ['nullable', 'in:they_owe_me,i_owe_them'],
            'paid_on' => ['nullable', 'date_format:Y-m-d'],
            'account_id' => ['nullable', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
            'transaction_id' => ['sometimes', 'ulid', 'unique:transactions,id'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'amount' => 'Whole UGX',
            'direction' => 'they_owe_me (default): they paid me back. i_owe_them: I paid them back.',
            'paid_on' => 'YYYY-MM-DD; defaults to today',
            'account_id' => 'Account the money came into (or, for i_owe_them, went out of)',
            'transaction_id' => 'Optional ULID for the transaction this creates',
        ];
    }

    public function handle(array $input): mixed
    {
        $person = Person::whereKey($input['person_id'])->firstOrFail();
        $direction = $input['direction'] ?? 'they_owe_me';
        $open = $person->ious()->where('direction', $direction)->whereIn('status', Iou::OPEN)
            ->orderBy('occurred_on')->orderBy('id')->get();
        $owed = $open->sum(fn (Iou $iou) => $iou->remaining());

        if ($input['amount'] > $owed) {
            throw ValidationException::withMessages(['amount' => 'That is more than the UGX '.number_format($owed).' open.']);
        }

        $transaction = isset($input['account_id']) ? Transaction::record([
            'id' => $input['transaction_id'] ?? null,
            'account_id' => $input['account_id'],
            'amount' => $input['amount'],
            'type' => $direction === 'they_owe_me' ? 'repaid' : 'lent',
            'note' => "{$person->name} paid back",
            'occurred_at' => $input['paid_on'] ?? null,
        ]) : null;

        $left = $input['amount'];
        $settled = [];

        foreach ($open as $iou) {
            if ($left === 0) {
                break;
            }

            $take = min($left, $iou->remaining());
            $left -= $take;

            IouPayment::create(['iou_id' => $iou->id, 'amount' => $take, 'paid_on' => $input['paid_on'] ?? today(), 'transaction_id' => $transaction?->id]);
            $iou->paid += $take;
            $iou->status = $iou->remaining() === 0 ? 'settled' : 'partly_paid';
            $iou->save();
            $settled[] = $iou;
        }

        return ['ious' => $settled, 'transaction' => $transaction, 'balance' => $person->balance()];
    }

    public function toolDescription(): string
    {
        return "Record that someone paid me back (or I paid them). Settles that person's open IOUs oldest first.";
    }
}
