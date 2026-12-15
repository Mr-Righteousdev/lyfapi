<?php

namespace App\Actions;

use App\Models\Category;
use Illuminate\Validation\Rule;

class SetBudget extends Action
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'string', Rule::exists('categories', 'id')->withoutTrashed()],
            'monthly_budget' => ['present', 'nullable', 'integer', 'min:0'],
        ];
    }

    public function descriptions(): array
    {
        return ['monthly_budget' => 'Whole UGX per month; null removes the budget'];
    }

    public function handle(array $input): mixed
    {
        $category = Category::whereKey($input['category_id'])->firstOrFail();
        $category->update(['monthly_budget' => $input['monthly_budget']]);

        return $category;
    }

    public function toolDescription(): string
    {
        return 'Set or clear the monthly budget for a spending category.';
    }
}
