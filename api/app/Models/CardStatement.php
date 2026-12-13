<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ledger_id', 'debt_id', 'cut_on', 'due_on', 'statement_balance_cents', 'minimum_payment_cents', 'no_interest_payment_cents', 'planned_payment_cents', 'interest_cents', 'interest_vat_cents', 'fees_cents', 'credit_limit_cents', 'currency', 'charges_transaction_id'])]
class CardStatement extends Model
{
    use BelongsToLedger;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'interest_cents' => 0, 'interest_vat_cents' => 0, 'fees_cents' => 0];

    protected function casts(): array
    {
        return [
            'cut_on' => 'date',
            'due_on' => 'date',
            'statement_balance_cents' => 'integer',
            'minimum_payment_cents' => 'integer',
            'no_interest_payment_cents' => 'integer',
            'planned_payment_cents' => 'integer',
            'interest_cents' => 'integer',
            'interest_vat_cents' => 'integer',
            'fees_cents' => 'integer',
            'credit_limit_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Debt, $this> */
    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }
}
