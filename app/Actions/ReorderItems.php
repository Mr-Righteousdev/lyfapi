<?php

namespace App\Actions;

use App\Models\ListItem;
use Illuminate\Validation\Rule;

class ReorderItems extends Action
{
    public function rules(): array
    {
        return [
            'list_id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['string', 'distinct'],
        ];
    }

    public function descriptions(): array
    {
        return ['ids' => 'Item ids in their new order'];
    }

    public function handle(array $input): mixed
    {
        foreach (array_values($input['ids']) as $position => $id) {
            ListItem::where('list_id', $input['list_id'])->whereKey($id)->update(['position' => $position + 1]);
        }

        return ['ids' => $input['ids']];
    }

    public function toolDescription(): string
    {
        return "Put a list's items in a new order.";
    }
}
