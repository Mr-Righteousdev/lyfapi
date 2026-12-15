<?php

namespace App\Actions;

use App\Models\Transaction;

class ListTransactions extends Action
{
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'account_id' => ['nullable', 'string'],
            'category_id' => ['nullable', 'string'],
            'type' => ['nullable', 'in:expense,income,transfer,lent,repaid'],
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'from' => 'Start date (inclusive), e.g. 2026-12-01',
            'to' => 'End date (inclusive), e.g. 2026-12-31',
            'search' => 'Text to find in the note',
            'limit' => 'Default 50',
        ];
    }

    public function handle(array $input): mixed
    {
        $transactions = Transaction::query()
            ->with('category:id,name', 'account:id,name')
            ->when($input['from'] ?? null, fn ($q, $from) => $q->where('occurred_at', '>=', now()->parse($from)->startOfDay()))
            ->when($input['to'] ?? null, fn ($q, $to) => $q->where('occurred_at', '<=', now()->parse($to)->endOfDay()))
            ->when($input['account_id'] ?? null, fn ($q, $id) => $q->where('account_id', $id))
            ->when($input['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($input['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($input['search'] ?? null, fn ($q, $search) => $q->where('note', 'like', "%{$search}%"))
            ->latest('occurred_at')
            ->limit($input['limit'] ?? 50)
            ->get();

        return ['transactions' => $transactions];
    }

    public function toolDescription(): string
    {
        return 'List transactions, newest first, filtered by date range, account, category, type or note text.';
    }
}
