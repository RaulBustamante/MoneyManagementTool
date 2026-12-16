<?php

namespace App\Models;

use App\Enums\DebtType;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['ledger_id', 'account_id', 'type', 'creditor', 'ordinary_rate', 'cat', 'payroll_deducted', 'balance_is_estimate', 'productive', 'productive_checked_on', 'original_cents', 'currency'])]
class Debt extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'payroll_deducted' => false, 'balance_is_estimate' => false, 'productive' => false];

    protected function casts(): array
    {
        return [
            'type' => DebtType::class,
            'creditor' => 'encrypted',
            'ordinary_rate' => 'decimal:4',
            'cat' => 'decimal:4',
            'payroll_deducted' => 'boolean',
            'balance_is_estimate' => 'boolean',
            'productive' => 'boolean',
            'productive_checked_on' => 'date',
            'original_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return HasOne<Envelope, $this> */
    public function envelope(): HasOne
    {
        return $this->hasOne(Envelope::class);
    }

    /** @return HasMany<CardStatement, $this> */
    public function statements(): HasMany
    {
        return $this->hasMany(CardStatement::class);
    }

    /** @return HasMany<InstallmentPlan, $this> */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    public function isCreditCard(): bool
    {
        return $this->type === DebtType::CreditCard;
    }
}
