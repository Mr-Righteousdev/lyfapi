<?php

namespace App\Actions;

use App\Models\ListItem;
use Illuminate\Validation\Rule;

class AddListItems extends Action
{
    public function rules(): array
    {
        return [
            'list_id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => ['sometimes', 'ulid', 'distinct', 'unique:list_items,id'],
            'items.*.text' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function descriptions(): array
    {
        return ['items' => 'Array of {text, quantity?, unit_price? (whole UGX)}; added at the end in order'];
    }

    public function handle(array $input): mixed
    {
        $position = (int) ListItem::where('list_id', $input['list_id'])->max('position');

        $items = [];
        foreach ($input['items'] as $item) {
            $items[] = ListItem::create([...$item, 'list_id' => $input['list_id'], 'position' => ++$position]);
        }

        return ['items' => $items];
    }

    public function toolDescription(): string
    {
        return 'Add one or more items to a list, e.g. sugar, soap, bread.';
    }
}
