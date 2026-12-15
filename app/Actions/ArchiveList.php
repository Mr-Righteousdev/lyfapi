<?php

namespace App\Actions;

use App\Models\ItemList;
use Illuminate\Validation\Rule;

class ArchiveList extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('lists', 'id')->withoutTrashed()],
            'archived' => ['nullable', 'boolean'],
        ];
    }

    public function descriptions(): array
    {
        return ['archived' => 'false to bring it back; default true'];
    }

    public function handle(array $input): mixed
    {
        $list = ItemList::whereKey($input['id'])->firstOrFail();
        $list->update(['archived' => $input['archived'] ?? true]);

        return $list;
    }

    public function toolDescription(): string
    {
        return 'Archive a list (or unarchive it).';
    }
}
