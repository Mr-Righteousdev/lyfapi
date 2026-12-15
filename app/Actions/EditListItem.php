<?php

namespace App\Actions;

use App\Models\ListItem;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EditListItem extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('list_items', 'id')->withoutTrashed()],
            'text' => ['sometimes', 'string', 'max:255'],
            'quantity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'unit_price' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function handle(array $input): mixed
    {
        $item = ListItem::whereKey($input['id'])->firstOrFail();
        $item->update(Arr::except($input, 'id'));

        return $item;
    }

    public function toolDescription(): string
    {
        return "Change a list item's text, quantity, price or note.";
    }
}
