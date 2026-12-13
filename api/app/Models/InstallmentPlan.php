<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Meses sin intereses" (RN-05): the full expense and liability are booked on the purchase date;
 * only each monthly installment enters the card envelope, when its statement includes it.
 */
#[Fillable(['ledger_id', 'debt_id', 'purchase_transaction_id', 'description', 'total_cents', 'monthly_cents', 'months', 'billed_count', 'prior_count', 'currency'])]
class InstallmentPlan extends Model
{
    use BelongsToLedger;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'billed_count' => 0, 'prior_count' => 0];

    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'total_cents' => 'integer',
            'monthly_cents' => 'integer',
            'months' => 'integer',
            'billed_count' => 'integer',
            'prior_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Transaction, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'purchase_transaction_id');
    }

    /** The last installment absorbs the rounding residue so the plan adds up to the total. */
    public function nextInstallmentCents(): int
    {
        return $this->billed_count === $this->months - 1
            ? $this->total_cents - $this->monthly_cents * ($this->months - 1)
            : $this->monthly_cents;
    }

    public function isFinished(): bool
    {
        return $this->billed_count >= $this->months;
    }
}
