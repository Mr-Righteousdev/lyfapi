<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Unguarded]
class NiaConversation extends Model
{
    use HasUlids;

    /** @return HasMany<NiaMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(NiaMessage::class, 'conversation_id')->orderBy('id');
    }
}
