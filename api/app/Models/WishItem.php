<?php

namespace App\Models;

use App\Enums\WishDecision;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something someone wants to buy and gave themselves a day to think about. It never moves money.
 */
#[Fillable(['ledger_id', 'description', 'amount_cents', 'currency', 'category_id', 'decide_after', 'decision', 'decided_at'])]
class WishItem extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'decision' => null, 'decided_at' => null];

    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'amount_cents' => 'integer',
            'category_id' => 'integer',
            'decide_after' => 'datetime',
            'decision' => WishDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    /** @param Builder<WishItem> $query */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('decided_at');
    }
}
