<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A list (named ItemList because `List` is reserved in PHP).
 *
 * @property string $title
 * @property string $type
 */
#[Unguarded]
class ItemList extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'lists';

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'pinned' => 'boolean', 'archived' => 'boolean'];
    }

    /** @return HasMany<ListItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ListItem::class, 'list_id')->orderBy('position');
    }

    /** Checked items: quantity (default 1) × unit price. Mirrored in lists_repo.dart. */
    public function checkedTotal(): int
    {
        return (int) $this->items()->where('checked', true)->get()
            ->sum(fn (ListItem $item) => ($item->quantity ?? 1) * ($item->unit_price ?? 0));
    }
}
