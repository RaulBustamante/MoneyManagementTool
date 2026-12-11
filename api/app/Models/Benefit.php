<?php

namespace App\Models;

use App\Enums\BenefitType;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Expected benefit (RN-03): it does not count toward the free amount or liquid net worth until received.
 */
#[Fillable(['ledger_id', 'type', 'expected_cents', 'currency', 'expected_on', 'received_transaction_id'])]
class Benefit extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN'];

    protected function casts(): array
    {
        return [
            'type' => BenefitType::class,
            'expected_cents' => 'integer',
            'expected_on' => 'date',
        ];
    }
}
