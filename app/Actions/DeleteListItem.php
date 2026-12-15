<?php

namespace App\Actions;

use App\Models\ListItem;
use Illuminate\Validation\Rule;

class DeleteListItem extends Action
{
    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('list_items', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        ListItem::whereKey($input['id'])->firstOrFail()->delete();

        return ['deleted' => $input['id']];
    }

    public function toolDescription(): string
    {
        return 'Remove an item from a list.';
    }
}
