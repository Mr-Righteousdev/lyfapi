<?php

namespace App\Actions;

use App\Models\ItemList;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EditList extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'title' => ['sometimes', 'string', 'max:255'],
            'date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'pinned' => ['sometimes', 'boolean'],
        ];
    }

    public function handle(array $input): mixed
    {
        $list = ItemList::whereKey($input['id'])->firstOrFail();
        $list->update(Arr::except($input, 'id'));

        return $list;
    }

    public function toolDescription(): string
    {
        return 'Rename a list, change its date, or pin/unpin it.';
    }
}
