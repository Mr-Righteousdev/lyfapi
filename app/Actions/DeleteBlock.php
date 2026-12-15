<?php

namespace App\Actions;

use App\Models\ScheduleBlock;
use Illuminate\Validation\Rule;

class DeleteBlock extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('schedule_blocks', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        ScheduleBlock::whereKey($input['id'])->firstOrFail()->delete();

        return ['deleted' => $input['id']];
    }

    public function toolDescription(): string
    {
        return 'Remove a block from a timetable.';
    }
}
