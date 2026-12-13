<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable entry of a transaction; it is never edited or deleted (RN-18).
 */
#[Fillable(['ledger_id', 'transaction_id', 'account_id', 'category_id', 'amount_cents', 'currency', 'fx_rate', 'fx_date', 'fx_source', 'amount_mxn_cents'])]
class Posting extends Model
{
    use BelongsToLedger;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'amount_mxn_cents' => 'integer',
            'fx_rate' => 'decimal:6',
            'fx_date' => 'date',
        ];
    }

    /** @return BelongsTo<Transaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
