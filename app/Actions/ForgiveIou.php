<?php

namespace App\Actions;

use App\Models\Iou;
use App\Models\Transaction;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Closes an IOU without payment. If money moved when it was opened, the unpaid part of that `lent` transaction
 * becomes an ordinary expense (or, for money I owed, income). The balance doesn't move: the money already left.
 */
class ForgiveIou extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('ious', 'id')->withoutTrashed()],
            'transaction_id' => ['sometimes', 'ulid', 'unique:transactions,id'],
        ];
    }

    public function descriptions(): array
    {
        return ['transaction_id' => 'Optional ULID for the expense this creates'];
    }

    public function handle(array $input): mixed
    {
        $iou = Iou::with('person', 'transaction')->whereKey($input['id'])->firstOrFail();

        if (! in_array($iou->status, Iou::OPEN, true)) {
            throw ValidationException::withMessages(['id' => "That IOU is already {$iou->status}."]);
        }

        $linked = $iou->transaction;
        $converted = null;

        if ($linked !== null && $iou->remaining() > 0) {
            $amount = min($iou->remaining(), $linked->amount);
            $theyOwedMe = $iou->direction === 'they_owe_me';

            // Shrink the loan and book the same amount as spending/income: net balance change is zero.
            $converted = Transaction::create([
                'id' => $input['transaction_id'] ?? null,
                'account_id' => $linked->account_id,
                'amount' => $amount,
                'type' => $theyOwedMe ? 'expense' : 'income',
                'note' => $theyOwedMe ? "Forgave {$iou->person->name}: {$iou->reason}" : "{$iou->person->name} forgave: {$iou->reason}",
                'occurred_at' => now(),
            ]);
            $rest = $linked->amount - $amount;
            $rest === 0 ? $linked->delete() : $linked->update(['amount' => $rest]);
        }

        $iou->update(['status' => 'forgiven']);

        return ['iou' => $iou->withoutRelations(), 'transaction' => $converted];
    }

    public function toolDescription(): string
    {
        return "Forgive what's left of an IOU. Money lent becomes an ordinary expense.";
    }
}
