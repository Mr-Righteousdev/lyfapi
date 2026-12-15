<?php

namespace App\Actions;

use App\Models\Capture;

class CaptureText extends Action
{
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'ulid', 'unique:captures,id'],
            'raw_text' => ['required', 'string', 'max:10000'],
            'origin' => ['nullable', 'in:share_sheet,voice,typed,sms'],
        ];
    }

    public function handle(array $input): mixed
    {
        return Capture::create([...$input, 'origin' => $input['origin'] ?? 'typed']);
    }

    public function toolDescription(): string
    {
        return 'Drop a note into the Inbox to sort later.';
    }
}
