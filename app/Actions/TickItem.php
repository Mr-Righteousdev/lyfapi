<?php

namespace App\Actions;

use App\Models\ListItem;
use Illuminate\Validation\Rule;

class TickItem extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('list_items', 'id')->withoutTrashed()],
            'checked' => ['nullable', 'boolean'],
        ];
    }

    public function descriptions(): array
    {
        return ['checked' => 'Default true; false to untick'];
    }

    public function handle(array $input): mixed
    {
        $item = ListItem::whereKey($input['id'])->firstOrFail();
        $item->update(['checked' => $input['checked'] ?? true]);

        return $item;
    }

    public function toolDescription(): string
    {
        return 'Tick (or untick) a list item.';
    }
}
