<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Input is validated by Actions, so the model is unguarded. */
#[Unguarded]
class Person extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'people';

    /** @return HasMany<Iou, $this> */
    public function ious(): HasMany
    {
        return $this->hasMany(Iou::class);
    }

    /** @return HasMany<Account, $this> */
    public function heldAccounts(): HasMany
    {
        return $this->hasMany(Account::class)->where('type', 'held');
    }

    /**
     * One number for the person screen: what they owe me, minus what I owe them and their money I'm still holding.
     * Mirrored in the app's people_repo.dart (personBalance).
     *
     * @return array{owed_to_me: int, i_owe: int, holding: int, net: int}
     */
    public function balance(): array
    {
        $open = $this->ious()->whereIn('status', Iou::OPEN)->get();
        $owedToMe = (int) $open->where('direction', 'they_owe_me')->sum(fn (Iou $iou) => $iou->remaining());
        $iOwe = (int) $open->where('direction', 'i_owe_them')->sum(fn (Iou $iou) => $iou->remaining());
        $holding = (int) $this->heldAccounts()->sum('balance');

        return ['owed_to_me' => $owedToMe, 'i_owe' => $iOwe, 'holding' => $holding, 'net' => $owedToMe - $iOwe - $holding];
    }
}
