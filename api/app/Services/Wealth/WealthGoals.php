<?php

namespace App\Services\Wealth;

use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\WealthGoal;
use Carbon\CarbonImmutable;

/**
 * Wealth goals with what they have and what to put in each week to arrive on time (INV-03).
 */
final class WealthGoals
{
    /**
     * @param  array<int, array{cents: int, mxn: int}>  $balances  by account id
     * @return list<array{id: int, name: string, account_id: int, account: string, target_cents: int, target_on: string|null, saved_cents: int, percent: int, weekly_cents: int|null, reached: bool}>
     */
    public function forLedger(int $ledgerId, array $balances, CarbonImmutable $today): array
    {
        return WealthGoal::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->with('account')->where('ledger_id', $ledgerId)->whereNull('archived_at')->orderBy('id')->get()
            ->map(function (WealthGoal $goal) use ($balances, $today): array {
                $saved = max($balances[$goal->account_id]['mxn'] ?? 0, 0);
                $missing = max($goal->target_cents - $saved, 0);

                return [
                    'id' => $goal->id,
                    'name' => $goal->name,
                    'account_id' => $goal->account_id,
                    'account' => (string) $goal->account?->name,
                    'target_cents' => $goal->target_cents,
                    'target_on' => $goal->target_on?->toDateString(),
                    'saved_cents' => $saved,
                    'percent' => $goal->target_cents > 0 ? min(intdiv($saved * 100, $goal->target_cents), 100) : 0,
                    'weekly_cents' => $this->weekly($missing, $goal->target_on?->toImmutable(), $today),
                    'reached' => $missing === 0,
                ];
            })->values()->all();
    }

    /** What to put in each week to arrive on the day; null without a day or when nothing is missing. */
    private function weekly(int $missing, ?CarbonImmutable $on, CarbonImmutable $today): ?int
    {
        if ($missing === 0 || $on === null) {
            return null;
        }
        $weeks = max((int) ceil($today->diffInDays($on, false) / 7), 1);

        return (int) ceil($missing / $weeks);
    }
}
