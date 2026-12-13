<?php

namespace App\Policies;

use App\Models\Ledger;
use App\Models\User;

final class LedgerPolicy
{
    public function view(User $user, Ledger $ledger): bool
    {
        return $ledger->user_id === $user->id;
    }

    public function update(User $user, Ledger $ledger): bool
    {
        return $ledger->user_id === $user->id;
    }
}
