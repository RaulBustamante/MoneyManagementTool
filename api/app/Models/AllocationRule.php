<?php

namespace App\Models;

use App\Enums\AllocationDestination;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One version of the rules that split a pay (RN-14). Versions are only added, never changed or deleted.
 */
#[Fillable(['ledger_id', 'effective_on', 'shares', 'reserve_account_id', 'cap_category_id'])]
class AllocationRule extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return [
            'effective_on' => 'date',
            'shares' => 'array',
            'reserve_account_id' => 'integer',
            'cap_category_id' => 'integer',
        ];
    }

    public function share(AllocationDestination $to): int
    {
        return (int) ($this->shares[$to->value] ?? 0);
    }
}
