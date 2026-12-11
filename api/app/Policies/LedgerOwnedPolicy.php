<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Explicit authorization on top of the global scope (D-05): a row is visible only to its ledger's owner.
 */
abstract class LedgerOwnedPolicy
{
    public function view(User $user, Model $model): bool
    {
        return method_exists($model, 'ownerId') && $model->ownerId() === $user->id;
    }
}
