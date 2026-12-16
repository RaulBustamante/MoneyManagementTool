<?php

namespace App\Services\Wealth;

use App\Models\Ledger;
use App\Models\WealthGoal;

final class WealthGoalService
{
    /**
     * @param  array{name: string, account_id: int, target_cents: int, target_on?: string|null}  $details
     */
    public function create(Ledger $ledger, array $details): WealthGoal
    {
        return WealthGoal::create([
            'ledger_id' => $ledger->id,
            'account_id' => $details['account_id'],
            'name' => $details['name'],
            'target_cents' => $details['target_cents'],
            'target_on' => $details['target_on'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function update(WealthGoal $goal, array $changes): WealthGoal
    {
        $goal->fill(array_intersect_key($changes, array_flip(['name', 'account_id', 'target_cents', 'target_on'])));
        if (array_key_exists('archived', $changes)) {
            $goal->archived_at = $changes['archived'] ? now() : null;
        }
        $goal->save();

        return $goal;
    }
}
