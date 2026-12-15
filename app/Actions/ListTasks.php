<?php

namespace App\Actions;

use App\Models\Task;

class ListTasks extends Action
{
    public function rules(): array
    {
        return ['filter' => ['nullable', 'in:today,upcoming,mum,open,done']];
    }

    public function descriptions(): array
    {
        return ['filter' => 'today = due today or overdue (default); upcoming = due later; mum = from Mum; done = recently completed'];
    }

    public function handle(array $input): mixed
    {
        $filter = $input['filter'] ?? 'today';
        $query = Task::query()->where('status', $filter === 'done' ? 'done' : 'open');

        match ($filter) {
            'today' => $query->where('due_at', '<=', today()->endOfDay()),
            'upcoming' => $query->where('due_at', '>', today()->endOfDay()),
            'mum' => $query->where('source', 'mum'),
            'done' => $query->where('completed_at', '>=', now()->subDays(14)),
            default => null,
        };

        return ['tasks' => $query->orderByRaw('due_at is null')->orderBy('due_at')->limit(100)->get()];
    }

    public function toolDescription(): string
    {
        return 'List tasks: today (incl. overdue), upcoming, from Mum, all open, or recently done.';
    }
}
