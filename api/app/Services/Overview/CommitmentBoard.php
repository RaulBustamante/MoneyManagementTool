<?php

namespace App\Services\Overview;

use App\Enums\ScheduledPaymentStatus;
use App\Models\Account;
use App\Models\Benefit;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Cycles\CycleWindow;
use App\Services\Cycles\PayCycleService;
use App\Services\Cycles\PayScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * What is owed, what comes due and what is about to arrive (COM-05, MOT-05, PRE-01).
 */
final class CommitmentBoard
{
    private const MAX_ROWS = 300;

    public function __construct(
        private readonly PayCycleService $_cycles,
        private readonly PayScheduleService $_paySchedules,
    ) {}

    /** @return array<string, mixed>|null */
    public function pay(Ledger $ledger, CycleWindow $cycle): ?array
    {
        $schedule = PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->first();
        if ($schedule === null || $cycle->nextPayday === null) {
            return null;
        }

        return [
            'weekday' => $schedule->weekday,
            'expected_net_cents' => $schedule->expected_net_cents,
            'account_id' => $schedule->account_id,
            'following_payday' => $this->_cycles->nextPayday($schedule, CarbonImmutable::parse($cycle->nextPayday))->toDateString(),
            'deductions' => $this->_paySchedules->suggestedDeductions($ledger, $cycle->nextPayday),
        ];
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return list<array<string, mixed>>
     */
    public function debts(Ledger $ledger, Collection $accounts, array $balances, CarbonImmutable $today): array
    {
        $names = $accounts->pluck('name', 'id');
        $lastCuts = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->groupBy('debt_id')
            ->selectRaw('debt_id, MAX(cut_on) AS cut')->pluck('cut', 'debt_id');
        $limit = $today->subDays((int) config('solvencia.days_until_stale_card'))->toDateString();

        return Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereIn('account_id', $accounts->modelKeys())->orderBy('id')->get()
            ->map(function (Debt $debt) use ($names, $balances, $lastCuts, $limit): array {
                $cut = isset($lastCuts[$debt->id]) ? substr((string) $lastCuts[$debt->id], 0, 10) : null;
                $owed = -($balances[$debt->account_id]['cents'] ?? 0);

                return [
                    'id' => $debt->id,
                    'account_id' => $debt->account_id,
                    'type' => $debt->type->value,
                    'name' => $names[$debt->account_id],
                    'creditor' => $debt->creditor,
                    'currency' => $debt->currency,
                    'balance_cents' => $owed,
                    'balance_mxn_cents' => -($balances[$debt->account_id]['mxn'] ?? 0),
                    'original_cents' => $debt->original_cents,
                    'ordinary_rate' => $debt->ordinary_rate === null ? null : (float) $debt->ordinary_rate,
                    'cat' => $debt->cat === null ? null : (float) $debt->cat,
                    'payroll_deducted' => $debt->payroll_deducted,
                    'balance_is_estimate' => $debt->balance_is_estimate,
                    'last_cut_on' => $cut,
                    'missing_statement' => $debt->isCreditCard() && $owed > 0 && ($cut === null || $cut < $limit),
                ];
            })->values()->all();
    }

    /**
     * Open commitments: everything overdue plus what is due within the horizon.
     *
     * @param  list<array<string, mixed>>  $debts
     * @return list<array<string, mixed>>
     */
    public function agenda(Ledger $ledger, array $debts, CarbonImmutable $today): array
    {
        $names = array_column($debts, 'name', 'id');
        $payments = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereNull('superseded_by_statement_id')
            ->whereDate('due_on', '<=', $today->addDays((int) config('solvencia.agenda_horizon_days'))->toDateString())
            ->orderBy('due_on')->orderBy('id')
            ->limit(self::MAX_ROWS)
            ->get();
        $withoutInterest = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', $payments->pluck('card_statement_id')->filter()->values())
            ->pluck('no_interest_payment_cents', 'id');

        return $payments->map(fn (ScheduledPayment $payment): array => $this->commitment($payment, $names, $withoutInterest, $today))->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function benefits(Ledger $ledger): array
    {
        $voided = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')
            ->where('ledger_id', $ledger->id)->whereNotNull('voided_at');

        return Benefit::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where(fn ($q) => $q->whereNull('received_transaction_id')->orWhereIn('received_transaction_id', $voided))
            ->orderBy('expected_on')
            ->get()
            ->map(fn (Benefit $benefit): array => [
                'id' => $benefit->id,
                'type' => $benefit->type->value,
                'expected_cents' => $benefit->expected_cents,
                'expected_on' => $benefit->expected_on->toDateString(),
            ])->values()->all();
    }

    /**
     * @param  array<int, string>  $names
     * @param  Collection<int, int>  $withoutInterest
     * @return array<string, mixed>
     */
    private function commitment(ScheduledPayment $payment, array $names, Collection $withoutInterest, CarbonImmutable $today): array
    {
        return [
            'id' => $payment->id,
            'name' => $names[$payment->debt_id ?? 0] ?? $payment->name,
            'debt_id' => $payment->debt_id,
            'category_id' => $payment->category_id,
            'is_statement' => $payment->card_statement_id !== null,
            'no_interest_cents' => $withoutInterest[$payment->card_statement_id ?? 0] ?? null,
            'due_on' => $payment->due_on->toDateString(),
            'amount_cents' => $payment->amount_cents,
            'remaining_cents' => $payment->remainingCents(),
            'currency' => $payment->currency,
            'essential' => $payment->essential,
            'payroll_deducted' => $payment->payroll_deducted,
            'overdue' => $payment->due_on->toDateString() < $today->toDateString(),
            'recurrence' => $payment->recurrence?->value,
            'sequence' => $payment->sequence,
            'sequence_total' => $payment->sequence_total,
        ];
    }
}
