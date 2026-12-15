<?php

namespace App\Actions;

use App\Models\ItemList;
use Illuminate\Validation\Rule;

/** Copy a list as a template: same items, all unticked. */
class DuplicateList extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'new_id' => ['sometimes', 'ulid', 'unique:lists,id'],
            'item_ids' => ['sometimes', 'array'],
            'item_ids.*' => ['ulid', 'distinct', 'unique:list_items,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function descriptions(): array
    {
        return ['item_ids' => 'Optional ULIDs for the copied items, in the original order', 'date' => 'YYYY-MM-DD for the copy'];
    }

    public function handle(array $input): mixed
    {
        $source = ItemList::with('items')->whereKey($input['id'])->firstOrFail();

        $copy = ItemList::create([
            'id' => $input['new_id'] ?? null,
            'title' => $input['title'] ?? $source->title,
            'type' => $source->type,
            'date' => $input['date'] ?? null,
            'paid_from' => $source->paid_from,
            'last_mode' => $source->last_mode,
            'person_id' => $source->person_id,
        ]);

        foreach ($source->items->values() as $i => $item) {
            $copy->items()->create([
                'id' => $input['item_ids'][$i] ?? null,
                ...$item->only('text', 'position', 'quantity', 'unit_price', 'note'),
            ]);
        }

        return $copy->load('items');
    }

    public function toolDescription(): string
    {
        return 'Copy a list (e.g. last Sunday\'s songs, or a regular shopping list) with all items unticked.';
    }
}
