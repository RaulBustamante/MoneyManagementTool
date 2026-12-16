<?php

namespace App\Services\Overview;

use App\Enums\AccountNature;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\EssentialBudget;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\CategorySpendingService;
use App\Services\Fx\FxService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * What a ledger is made of, with its figures of today: accounts, categories, envelopes and rates.
 */
final class LedgerCatalog
{
    public function __construct(
        private readonly CategorySpendingService $_spending,
        private readonly CategoryHabits $_habits,
        private readonly FxService $_fx,
    ) {}

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return list<array<string, mixed>>
     */
    public function accounts(Ledger $ledger, Collection $accounts, array $balances, CarbonImmutable $today): array
    {
        $lastMoves = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('postings as p', 'p.transaction_id', '=', 'transactions.id')
            ->where('transactions.ledger_id', $ledger->id)
            ->whereNull('transactions.voided_at')
            ->whereNotNull('p.account_id')
            ->groupBy('p.account_id')
            ->selectRaw('p.account_id AS moved_account_id, MAX(transactions.occurred_on) AS last_on')
            ->pluck('last_on', 'moved_account_id');
        $limit = $this->staleLimit($today);

        return $accounts->map(function (Account $account) use ($balances, $lastMoves, $limit): array {
            $sign = $account->type->nature() === AccountNature::Asset ? 1 : -1;
            $updatedOn = max(substr((string) ($lastMoves[$account->id] ?? ''), 0, 10), $account->balance_confirmed_on?->toDateString() ?? '');

            return [
                'id' => $account->id,
                'type' => $account->type->value,
                'name' => $account->name,
                'institution' => $account->institution,
                'currency' => $account->currency,
                'for_living' => $account->for_living,
                'liquid' => $account->liquid,
                'deductible' => $account->deductible,
                'balance_cents' => $sign * ($balances[$account->id]['cents'] ?? 0),
                'balance_mxn_cents' => $sign * ($balances[$account->id]['mxn'] ?? 0),
                'updated_on' => $updatedOn === '' ? null : $updatedOn,
                'stale' => $account->for_living && $updatedOn < $limit, // MOT-04
            ];
        })->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function categories(Ledger $ledger, string $from, string $to): array
    {
        $categories = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('archived_at')->orderBy('id')->get();
        $budgets = EssentialBudget::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->pluck('weekly_cents', 'category_id');
        $spent = $this->_spending->spent($ledger->id, $categories->modelKeys(), $from, $to);
        $habits = $this->_habits->forLedger($ledger->id);

        return $categories->map(fn (Category $category): array => [
            'id' => $category->id,
            'kind' => $category->kind->value,
            'name' => $category->name,
            'system_key' => $category->system_key?->value,
            'essential' => (bool) $category->essential,
            'one_off' => (bool) $category->one_off,
            'passive' => (bool) $category->passive,
            'weekly_cap_cents' => $category->weekly_cap_cents,
            'weekly_budget_cents' => isset($budgets[$category->id]) ? (int) $budgets[$category->id] : null,
            'spent_cents' => $spent[$category->id] ?? 0,
            'uses' => $habits[$category->id]['uses'] ?? 0,
            'last_account_id' => $habits[$category->id]['account_id'] ?? null,
        ])->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function envelopes(Ledger $ledger): array
    {
        $sums = EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->where('ledger_id', $ledger->id)
            ->groupBy('envelope_id')
            ->selectRaw('envelope_id, SUM(amount_cents) AS cents')
            ->pluck('cents', 'envelope_id');

        // Card and tax envelopes are read through the card reserve and the business summary.
        return Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('archived_at')
            ->whereNotIn('type', [EnvelopeType::Tax->value, EnvelopeType::CardPayment->value])
            ->orderBy('id')->get()
            ->map(fn (Envelope $envelope): array => [
                'id' => $envelope->id,
                'type' => $envelope->type->value,
                'name' => $envelope->name,
                'currency' => $envelope->currency,
                'balance_cents' => (int) ($sums[$envelope->id] ?? 0),
                'target_cents' => $envelope->target_cents,
                'target_on' => $envelope->target_on?->toDateString(),
            ])->values()->all();
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @return list<array<string, mixed>>
     */
    public function rates(Ledger $ledger, Collection $accounts, CarbonImmutable $today): array
    {
        $limit = $this->staleLimit($today);

        return $accounts->pluck('currency')->unique()->reject(fn (string $currency) => $currency === Money::BASE_CURRENCY)
            ->map(function (string $currency) use ($ledger, $today, $limit): array {
                $quote = $this->_fx->quote($currency, $today->toDateString(), $ledger->ownerId());

                return ['currency' => $currency, 'rate' => $quote?->rate, 'rate_on' => $quote?->on, 'source' => $quote?->source, 'stale' => $quote === null || $quote->on < $limit];
            })->values()->all();
    }

    private function staleLimit(CarbonImmutable $today): string
    {
        return $today->subDays((int) config('solvencia.days_until_stale'))->toDateString();
    }
}
