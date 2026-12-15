<?php

namespace App\Actions;

use App\Models\ItemList;
use Illuminate\Validation\Rule;

class CreateList extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:lists,id'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:shopping,plain,checklist'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'pinned' => ['nullable', 'boolean'],
            'paid_from' => ['nullable', 'string', Rule::exists('accounts', 'id')->withoutTrashed()],
        ];
    }

    public function descriptions(): array
    {
        return ['date' => 'YYYY-MM-DD, e.g. the Sunday a song list is for', 'paid_from' => 'Shopping: account it is usually paid from'];
    }

    public function handle(array $input): mixed
    {
        return ItemList::create([...$input, 'type' => $input['type'] ?? 'plain']);
    }

    public function toolDescription(): string
    {
        return 'Create a list: shopping (with prices and a total), plain (e.g. songs for Sunday) or checklist.';
    }
}
