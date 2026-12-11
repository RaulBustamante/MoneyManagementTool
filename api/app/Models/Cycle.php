<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pay-to-pay cycle. It starts when the pay deposit is registered (RN-09); if that deposit is voided,
 * the cycle stops being current because PayCycleService only reads cycles with a valid deposit.
 */
#[Fillable(['ledger_id', 'pay_transaction_id', 'started_on', 'iso_year', 'iso_week', 'closed_at', 'snapshot', 'adjustment', 'adjustment_met'])]
class Cycle extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'iso_year' => 'integer',
            'iso_week' => 'integer',
            'closed_at' => 'datetime',
            'snapshot' => 'array',
            'adjustment_met' => 'boolean',
        ];
    }
}
