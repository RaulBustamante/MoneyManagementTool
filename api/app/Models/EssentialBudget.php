<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['ledger_id', 'category_id', 'weekly_cents', 'currency'])]
class EssentialBudget extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN'];

    protected function casts(): array
    {
        return ['weekly_cents' => 'integer'];
    }
}
