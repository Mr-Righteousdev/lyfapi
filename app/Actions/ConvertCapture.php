<?php

namespace App\Actions;

use App\Models\Capture;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Turns an Inbox capture into a task, expense or list item (or dismisses it). */
class ConvertCapture extends Action
{
    /** N-08: when Nia sorts a capture, it's a proposal you approve. */
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', Rule::exists('captures', 'id')->withoutTrashed()],
            'to' => ['required', 'in:task,expense,list_item,dismiss'],
            'target_id' => ['sometimes', 'ulid'],
            'title' => ['nullable', 'string', 'max:255'],
            'from_mum' => ['nullable', 'boolean'],
            'due_at' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'related_type' => ['nullable', 'string', 'max:50'],
            'related_id' => ['nullable', 'string', 'max:26'],
            'account_id' => ['required_if:to,expense', 'nullable', 'string'],
            'amount' => ['required_if:to,expense', 'nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'string'],
            'list_id' => ['required_if:to,list_item', 'nullable', 'string'],
        ];
    }

    public function descriptions(): array
    {
        return [
            'target_id' => 'Optional ULID for the record this creates',
            'title' => 'Task title / expense note / item text; defaults to the capture text',
            'from_mum' => 'Tasks: mark as from Mum',
            'related_type' => 'Tasks: e.g. tenant, to make it a rental task',
        ];
    }

    public function handle(array $input): mixed
    {
        $capture = Capture::whereKey($input['id'])->firstOrFail();

        if ($capture->status !== 'new') {
            throw ValidationException::withMessages(['id' => "That capture is already {$capture->status}."]);
        }

        $text = $input['title'] ?? mb_substr($capture->raw_text, 0, 255);
        $id = $input['target_id'] ?? null;

        [$type, $record] = match ($input['to']) {
            'task' => ['task', app(CreateTask::class)->run(array_filter([
                'id' => $id, 'title' => $text, 'notes' => $capture->raw_text === $text ? null : $capture->raw_text,
                'due_at' => $input['due_at'] ?? null, 'remind_at' => $input['remind_at'] ?? null,
                'source' => ($input['from_mum'] ?? false) ? 'mum' : 'capture',
                'related_type' => $input['related_type'] ?? null, 'related_id' => $input['related_id'] ?? null,
            ], fn ($v) => $v !== null))],
            'expense' => ['transaction', app(AddExpense::class)->run(array_filter([
                'id' => $id, 'account_id' => $input['account_id'], 'amount' => $input['amount'],
                'category_id' => $input['category_id'] ?? null, 'note' => $text,
            ], fn ($v) => $v !== null))],
            'list_item' => ['list_item', app(AddListItems::class)->run([
                'list_id' => $input['list_id'], 'items' => [array_filter(['id' => $id, 'text' => $text])],
            ])['items'][0]],
            default => [null, null],
        };

        $capture->update([
            'status' => $type === null ? 'dismissed' : 'converted',
            'converted_to_type' => $type,
            'converted_to_id' => $record?->id,
        ]);

        return ['capture' => $capture, 'record' => $record];
    }

    public function toolDescription(): string
    {
        return 'Sort an Inbox capture: make it a task (optionally from Mum or about a tenant), an expense, a list item, or dismiss it.';
    }
}
