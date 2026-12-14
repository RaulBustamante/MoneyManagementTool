<?php

namespace App\Services\Debts;

use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\InstallmentPlan;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Cards\CardReserveCalculator;
use App\Services\Cards\CardReserveLine;
use App\Services\Cards\StatementCoverage;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The balance that charges, or will charge, interest above the threshold (RN-17). A loan counts whole.
 * A card only counts what its last due statement was short of, plus charges that its envelope does not
 * cover: purchases without interest on time and purchases already set aside are not expensive.
 */
final class ExpensiveDebt
{
    private const STATEMENTS_BACK_DAYS = 120;

    public function __construct(
        private readonly DebtCost $_cost,
        private readonly StatementCoverage $_coverage,
        private readonly CardReserveCalculator $_cards,
    ) {}

    /**
     * @param  array<int, array{cents: int, mxn: int}>  $balances  by account id
     * @return array{cents: int, items: list<array{id: int, cents: int}>, unknown: list<int>} MXN cents; `unknown` are debts without a rate
     */
    public function forLedger(int $ledgerId, array $balances, CarbonImmutable $today): array
    {
        $owing = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->orderBy('id')
            ->get(['id', 'account_id', 'type', 'cat', 'ordinary_rate'])
            ->filter(fn (Debt $debt): bool => ($balances[$debt->account_id]['cents'] ?? 0) < 0);
        $expensive = $owing->filter(fn (Debt $debt): bool => $this->_cost->isExpensive($debt) === true);
        $onCards = $this->onCards($ledgerId, $expensive->filter(fn (Debt $debt): bool => $debt->isCreditCard()), $balances, $today);

        $items = [];
        foreach ($expensive as $debt) {
            $owed = -$balances[$debt->account_id]['cents'];
            $cents = $debt->isCreditCard() ? $onCards[$debt->id] : $owed;
            if ($cents > 0) {
                $items[] = ['id' => $debt->id, 'cents' => $this->inMxn($cents, $owed, -$balances[$debt->account_id]['mxn'])];
            }
        }

        return [
            'cents' => array_sum(array_column($items, 'cents')),
            'items' => $items,
            'unknown' => $owing->filter(fn (Debt $debt): bool => $this->_cost->isExpensive($debt) === null)->pluck('id')->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Debt>  $cards
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array<int, int> native cents by debt id
     */
    private function onCards(int $ledgerId, Collection $cards, array $balances, CarbonImmutable $today): array
    {
        if ($cards->isEmpty()) {
            return [];
        }

        $ids = $cards->pluck('id')->all();
        $on = $today->toDateString();
        $envelopes = collect($this->_cards->forLedger($ledgerId, $on, $on))->keyBy(fn (CardReserveLine $line): int => $line->debtId);
        $unbilled = $this->unbilled($ids);
        $statements = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('debt_id', $ids)
            ->whereDate('cut_on', '<=', $on)
            ->whereDate('cut_on', '>=', $today->subDays(self::STATEMENTS_BACK_DAYS)->toDateString())
            ->orderBy('cut_on')->orderBy('id')
            ->get(['id', 'debt_id', 'cut_on', 'due_on', 'no_interest_payment_cents']);
        $missing = $this->_coverage->shortfalls($statements, fn (): string => $on);
        $byCard = $statements->groupBy('debt_id');

        return $cards->mapWithKeys(function (Debt $card) use ($balances, $on, $envelopes, $unbilled, $missing, $byCard): array {
            $own = $byCard->get($card->id, new Collection);
            $last = $own->last();
            $due = $own->last(fn (CardStatement $statement): bool => $statement->due_on->toDateString() < $on);
            $billed = $last === null ? 0 : $missing[$last->id];
            $late = $due === null ? 0 : $missing[$due->id];
            // Purchases without interest that no cut has billed yet cost nothing.
            $owed = max(-$balances[$card->account_id]['cents'] - ($unbilled[$card->id] ?? 0), 0);
            $line = $envelopes->get($card->id);
            $covered = $line === null ? 0 : $line->envelopePostCutCents + max($line->envelopePreCutCents - $billed, 0);
            $uncovered = max(max($owed - max($billed, $late), 0) - $covered, 0);

            return [$card->id => min($late + $uncovered, $owed)];
        })->all();
    }

    /**
     * @param  list<int>  $debtIds
     * @return array<int, int>
     */
    private function unbilled(array $debtIds): array
    {
        return InstallmentPlan::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('debt_id', $debtIds)
            ->whereColumn('billed_count', '<', 'months')
            ->whereIn('purchase_transaction_id', Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->whereNull('voided_at'))
            ->groupBy('debt_id')
            ->selectRaw('debt_id, SUM(total_cents - monthly_cents * billed_count) AS cents')
            ->pluck('cents', 'debt_id')
            ->map(fn ($cents): int => (int) $cents)
            ->all();
    }

    private function inMxn(int $cents, int $owed, int $owedMxn): int
    {
        return $owed === $owedMxn ? $cents : Money::convert($cents, bcdiv((string) $owedMxn, (string) $owed, 10));
    }
}
