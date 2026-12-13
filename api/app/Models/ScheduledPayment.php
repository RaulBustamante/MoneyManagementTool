<?php

namespace App\Models;

use App\Enums\Recurrence;
use App\Enums\ScheduledPaymentStatus;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A commitment in the agenda. status and paid_cents are a cache derived from payment links
 * by ScheduledPaymentSettler (RN-19): they are never typed in.
 */
#[Fillable(['ledger_id', 'debt_id', 'card_statement_id', 'name', 'due_on', 'amount_cents', 'currency', 'essential', 'payroll_deducted', 'recurrence', 'category_id', 'series_uuid', 'series_anchor_on', 'sequence', 'sequence_total'])]
class ScheduledPayment extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'status' => 'pending', 'paid_cents' => 0, 'essential' => false, 'payroll_deducted' => false];

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'due_on' => 'date',
            'amount_cents' => 'integer',
            'paid_cents' => 'integer',
            'essential' => 'boolean',
            'payroll_deducted' => 'boolean',
            'status' => ScheduledPaymentStatus::class,
            'recurrence' => Recurrence::class,
            'series_anchor_on' => 'date',
            'sequence' => 'integer',
            'sequence_total' => 'integer',
        ];
    }

    /** @return BelongsTo<Debt, $this> */
    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }

    public function remainingCents(): int
    {
        return max($this->amount_cents - $this->paid_cents, 0);
    }
}
