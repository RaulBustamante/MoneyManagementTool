<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Ties a transaction to the commitment it pays. A voided transaction's link stops counting.
 */
#[Fillable(['ledger_id', 'scheduled_payment_id', 'transaction_id', 'amount_cents'])]
class PaymentLink extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }
}
