<?php

namespace App\Actions;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class MonthSummary extends Action
{
    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m']];
    }

    public function descriptions(): array
    {
        return ['month' => 'YYYY-MM; defaults to this month'];
    }

    public function handle(array $input): mixed
    {
        $start = Carbon::parse(($input['month'] ?? now()->format('Y-m')).'-01')->startOfMonth();

        // Only my own money: held accounts (someone else's) and lent/repaid never count as spending.
        $mine = fn (): Builder => Transaction::query()
            ->whereBetween('occurred_at', [$start, $start->copy()->endOfMonth()])
            ->whereHas('account', fn ($q) => $q->withTrashed()->where('counts_as_mine', true));

        $spentByCategory = $mine()->where('type', 'expense')
            ->selectRaw('category_id, sum(amount) as spent')
            ->groupBy('category_id')
            ->pluck('spent', 'category_id');

        $categories = Category::query()->where('type', 'expense')->orderBy('name')->get()
            ->map(fn (Category $category) => [
                'category_id' => $category->id,
                'name' => $category->name,
                'spent' => (int) ($spentByCategory[$category->id] ?? 0),
                'budget' => $category->monthly_budget,
            ])
            ->filter(fn (array $row) => $row['spent'] > 0 || $row['budget'] !== null)
            ->values();

        return [
            'month' => $start->format('Y-m'),
            'spent' => (int) $spentByCategory->sum(),
            'uncategorised' => (int) ($spentByCategory[''] ?? 0),
            'income' => (int) $mine()->where('type', 'income')->sum('amount'),
            'categories' => $categories,
        ];
    }

    public function toolDescription(): string
    {
        return "A month's personal spending and income, with spend vs budget per category. Excludes held (other people's) money and loans.";
    }
}
