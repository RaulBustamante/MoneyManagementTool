<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something to buy that is worth having, such as the down payment of a lot or a house (INV-03). What
 * it has is the balance of the account where its money is kept.
 */
#[Fillable(['ledger_id', 'account_id', 'name', 'target_cents', 'target_on', 'archived_at'])]
class WealthGoal extends Model
{
    use BelongsToLedger, SoftDeletes;

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'target_cents' => 'integer',
            'target_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
