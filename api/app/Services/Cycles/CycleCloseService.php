<?php

namespace App\Services\Cycles;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use App\Services\Balances\AccountBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * The weekly close (CIE-01). Only the week that just ended can be closed, after every bank balance was
 * confirmed (CIE-04), and its figures never change again (CIE-05): what is corrected later shows up in
 * the next close (TC-027).
 */
final class CycleCloseService
{
    private const HISTORY_WEEKS = 26;

    public function __construct(
        private readonly PayCycleService $_cycles,
        private readonly WeekFiguresService $_figures,
        private readonly WeekQuestionsService $_questions,
        private readonly WeekLabels $_labels,
        private readonly AccountBalanceService $_balances,
        private readonly AuditLogger $_audit,
    ) {}

    /** The week that the last deposit ended, unless it is already closed. */
    public function pending(Ledger $ledger, CarbonImmutable $today): ?EndedWeek
    {
        $current = $this->paidCycles($ledger)->whereDate('started_on', '<=', $today->toDateString())->first();
        if ($current === null) {
            return null;
        }

        $startedOn = $current->started_on->toDateString();
        $lastDay = CarbonImmutable::parse($startedOn)->subDay();
        $ended = $this->paidCycles($ledger)->whereDate('started_on', '<', $startedOn)->first();
        if ($ended === null) {
            return $this->beforeFirstDeposit($ledger, $current, $lastDay);
        }

        return $ended->closed_at !== null ? null : new EndedWeek(
            $ended, $ended->started_on->toDateString(), $lastDay->toDateString(), (int) $ended->iso_year, (int) $ended->iso_week,
            $current->opening_free_cents, $current->opening_caps,
        );
    }

    /**
     * The week waiting to be closed with its figures, before anything is frozen.
     *
     * @return array<string, mixed>|null
     */
    public function review(Ledger $ledger, CarbonImmutable $today): ?array
    {
        $week = $this->pending($ledger, $today);
        if ($week === null) {
            return null;
        }

        return [
            ...$this->_labels->apply($ledger->id, [$this->figures($ledger, $week, $this->bankAccounts($ledger), $today)])[0],
            'previous_adjustment' => $this->adjustment($ledger),
        ];
    }

    /**
     * What the person decided to change in the last close, until the next one asks whether it was met
     * (CIE-06).
     *
     * @return array{iso_week: int, text: string}|null
     */
    public function adjustment(Ledger $ledger): ?array
    {
        $last = $this->lastClosed($ledger);

        return $last === null || $last->adjustment === null || $last->adjustment_met !== null
            ? null
            : ['iso_week' => (int) $last->iso_week, 'text' => $last->adjustment];
    }

    /**
     * @param  string|null  $adjustment  the one thing to change next week
     * @param  bool|null  $previousMet  whether the adjustment of the close before was met; null if not answered
     */
    public function close(Ledger $ledger, string $from, CarbonImmutable $today, ?string $adjustment = null, ?bool $previousMet = null): Cycle
    {
        return DB::transaction(function () use ($ledger, $from, $today, $adjustment, $previousMet): Cycle {
            // One at a time: two taps, or the phone and the PC, close the same week once.
            Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereKey($ledger->id)->lockForUpdate()->first(['id']);
            $closed = $this->cycles($ledger)->closed()->whereDate('started_on', $from)->first();
            if ($closed !== null) {
                return $closed;
            }

            $week = $this->pending($ledger, $today);
            if ($week === null || $week->from !== $from) {
                throw new \DomainException('That week is not waiting to be closed.');
            }
            $accounts = $this->bankAccounts($ledger);
            if ($accounts->contains(fn (Account $account): bool => ($account->balance_confirmed_on?->toDateString() ?? '') <= $week->to)) {
                throw new \DomainException('Every balance is confirmed before a week is closed.');
            }

            if ($previousMet !== null && $this->adjustment($ledger) !== null) {
                $this->lastClosed($ledger)?->update(['adjustment_met' => $previousMet]);
            }
            $cycle = $week->cycle ?? new Cycle([
                'ledger_id' => $ledger->id, 'started_on' => $week->from, 'iso_year' => $week->isoYear, 'iso_week' => $week->isoWeek,
            ]);
            $cycle->forceFill([
                'closed_at' => now(),
                'adjustment' => $adjustment,
                'snapshot' => [
                    ...$this->figures($ledger, $week, $accounts, $today),
                    'accounts' => $this->balances($ledger, $accounts),
                    'last_transaction_id' => (int) Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->max('id'),
                ],
            ])->save();
            $this->_audit->record($cycle, 'closed', ['iso_year' => $week->isoYear, 'iso_week' => $week->isoWeek]);

            return $cycle;
        });
    }

    /**
     * Weeks already closed, newest first, as they were on the day of their close.
     *
     * @return list<array<string, mixed>>
     */
    public function history(Ledger $ledger): array
    {
        $weeks = $this->cycles($ledger)->closed()->orderByDesc('started_on')->limit(self::HISTORY_WEEKS)->get()
            ->map(fn (Cycle $cycle): array => [
                'id' => $cycle->id,
                ...Arr::except($cycle->snapshot, ['accounts', 'last_transaction_id']),
                'adjustment' => $cycle->adjustment,
                'adjustment_met' => $cycle->adjustment_met,
            ])->values()->all();

        return $this->_labels->apply($ledger->id, $weeks);
    }

    /**
     * Whoever starts in the middle of a week also closes it: from the payday before the first deposit.
     */
    private function beforeFirstDeposit(Ledger $ledger, Cycle $first, CarbonImmutable $lastDay): ?EndedWeek
    {
        $schedule = PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->first();
        if ($schedule === null || $this->cycles($ledger)->whereNull('pay_transaction_id')->exists() || ! $this->hadStarted($ledger, $lastDay)) {
            return null;
        }

        // A deposit that arrived late still ends the week of its own payday.
        $depositOn = $lastDay->addDay();
        $payday = $this->_cycles->nextPayday($schedule, $lastDay);
        $payday = $payday->toDateString() === $depositOn->toDateString() ? $payday : $this->_cycles->previousPayday($schedule, $depositOn);

        return new EndedWeek(
            null, $this->_cycles->previousPayday($schedule, $payday)->toDateString(), $lastDay->toDateString(),
            (int) $lastDay->isoFormat('GGGG'), $lastDay->isoWeek(), $first->opening_free_cents, $first->opening_caps,
        );
    }

    /** Bank charges are dated on the cut of their statement, so they do not mean the app was already in use. */
    private function hadStarted(Ledger $ledger, CarbonImmutable $by): bool
    {
        return Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->valid()
            ->where('ledger_id', $ledger->id)
            ->where('type', '!=', TransactionType::CardCharges->value)
            ->where('occurred_on', '<=', $by->toDateString().' 23:59:59')
            ->exists();
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @return array<string, mixed>
     */
    private function figures(Ledger $ledger, EndedWeek $week, Collection $accounts, CarbonImmutable $today): array
    {
        $lastClosed = $this->lastClosed($ledger);
        $late = $lastClosed === null ? new WeekFigures : $this->_figures->changedSince($ledger->id, $lastClosed);

        return [
            ...$week->toArray(),
            ...$this->_figures->between($ledger->id, $week->from, $week->to)->toArray(),
            'leftover_cents' => $week->leftoverCents,
            'bank_difference_cents' => $this->bankDifference($ledger, $accounts, $week->to, $today),
            'late' => $late->toArray(),
            'questions' => $this->_questions->answer($ledger->id, $week),
        ];
    }

    private function lastClosed(Ledger $ledger): ?Cycle
    {
        return $this->cycles($ledger)->closed()->orderByDesc('started_on')->first();
    }

    /**
     * How far the app was from the banks: every adjustment since the week ended, without letting one
     * that was short hide another that was over.
     *
     * @param  Collection<int, Account>  $accounts
     */
    private function bankDifference(Ledger $ledger, Collection $accounts, string $weekEnd, CarbonImmutable $today): int
    {
        return (int) Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledger->id)
            ->whereIn('postings.account_id', $accounts->modelKeys())
            ->where('t.type', TransactionType::Adjustment->value)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [CarbonImmutable::parse($weekEnd)->addDay()->toDateString(), $today->toDateString().' 23:59:59'])
            ->selectRaw('SUM(ABS(postings.amount_mxn_cents)) AS cents')
            ->value('cents');
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @return list<array{account_id: int, currency: string, cents: int}>
     */
    private function balances(Ledger $ledger, Collection $accounts): array
    {
        $balances = $this->_balances->forLedger($ledger->id);

        return $accounts->map(fn (Account $account): array => [
            'account_id' => $account->id, 'currency' => $account->currency, 'cents' => $balances[$account->id]['cents'] ?? 0,
        ])->values()->all();
    }

    /** @return Collection<int, Account> the accounts a person checks against a bank: to live on and the reserve */
    private function bankAccounts(Ledger $ledger): Collection
    {
        return Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('system_key')->whereNull('archived_at')
            ->where(fn (Builder $query) => $query->where('for_living', true)->orWhere('liquid', true))
            ->orderBy('id')
            ->get(['id', 'currency', 'balance_confirmed_on']);
    }

    /** @return Builder<Cycle> */
    private function paidCycles(Ledger $ledger): Builder
    {
        return $this->cycles($ledger)->paid()->orderByDesc('started_on')->orderByDesc('id');
    }

    /** @return Builder<Cycle> */
    private function cycles(Ledger $ledger): Builder
    {
        return Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id);
    }
}
