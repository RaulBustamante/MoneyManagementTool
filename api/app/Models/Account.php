<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\SystemAccount;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['ledger_id', 'type', 'name', 'currency', 'for_living', 'liquid', 'deductible', 'institution', 'system_key', 'archived_at', 'balance_confirmed_on'])]
class Account extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN', 'for_living' => false, 'liquid' => false, 'deductible' => false];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'system_key' => SystemAccount::class,
            'for_living' => 'boolean',
            'liquid' => 'boolean',
            'deductible' => 'boolean',
            'name' => 'encrypted',
            'institution' => 'encrypted',
            'archived_at' => 'datetime',
            'balance_confirmed_on' => 'date',
        ];
    }

    /** @return HasMany<Posting, $this> */
    public function postings(): HasMany
    {
        return $this->hasMany(Posting::class);
    }

    /** @return HasOne<Debt, $this> */
    public function debt(): HasOne
    {
        return $this->hasOne(Debt::class);
    }
}
