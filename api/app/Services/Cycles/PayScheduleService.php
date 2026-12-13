<?php

namespace App\Services\Cycles;

use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use App\Services\Debts\InterestEstimator;
use App\Services\Ledgers\LedgerDirectory;
use Carbon\CarbonImmutable;

/**
 * When and how much someone gets paid, and what their payroll takes out before it arrives (MOT-05, RN-06).
 */
final class PayScheduleService
{
    private const MAX_MOVE_DAYS = 6;

    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly AccountBalanceService $_balances,
        private readonly InterestEstimator $_interest,
    ) {}

    public function configure(Ledger $ledger, int $weekday, int $expectedNetCents, Account $account): PaySchedule
    {
        return PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->updateOrCreate(
            ['ledger_id' => $ledger->id],
            [
                'weekday' => $weekday,
                'expected_net_cents' => $expectedNetCents,
                'account_id' => $account->id,
                'category_id' => $this->_directory->systemCategory($ledger->id, SystemCategory::Salary)->id,
            ],
        );
    }

    /**
     * Moves one payday (holiday, early deposit). Moving a payday that was already moved changes the same exception.
     */
    public function movePayday(PaySchedule $schedule, string $from, string $to): PaySchedule
    {
        $exceptions = $schedule->exceptions ?? [];
        $original = array_search($from, $exceptions, true) ?: $from;
        $day = CarbonImmutable::parse($original);
        if ($day->dayOfWeekIso !== $schedule->weekday || abs($day->diffInDays(CarbonImmutable::parse($to))) > self::MAX_MOVE_DAYS) {
            throw new \DomainException('A payday moves at most six days from its usual date.');
        }

        if ($original === $to) {
            unset($exceptions[$original]);
        } else {
            $exceptions[$original] = $to;
        }
        $schedule->forceFill(['exceptions' => $exceptions === [] ? null : $exceptions])->save();

        return $schedule;
    }

    /**
     * Payroll installments that this pay brings already discounted, split with the debt's rate.
     *
     * @return list<array{debt_id: int, scheduled_payment_id: int, capital_cents: int, interest_cents: int}>
     */
    public function suggestedDeductions(Ledger $ledger, string $payday): array
    {
        $payments = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where('payroll_deducted', true)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereNotNull('debt_id')
            ->whereDate('due_on', '<=', $payday)
            ->with(['debt' => fn ($q) => $q->withoutGlobalScope(OwnedByAuthenticatedUser::class)])
            ->orderBy('due_on')->orderBy('id')
            ->get();
        if ($payments->isEmpty()) {
            return [];
        }

        $balances = $this->_balances->forLedger($ledger->id);
        $suggested = [];
        foreach ($payments as $payment) {
            $owed = -($balances[$payment->debt->account_id]['cents'] ?? 0);
            $installment = min($payment->remainingCents(), max($owed, 0));
            if ($installment === 0) {
                continue;
            }
            $cost = $payment->debt->ordinary_rate === null
                ? 0
                : $this->_interest->withinInstallment($owed, (string) $payment->debt->ordinary_rate, $payment->recurrence?->days() ?? 7, $installment)->totalCents();
            $suggested[] = [
                'debt_id' => $payment->debt_id,
                'scheduled_payment_id' => $payment->id,
                'capital_cents' => $installment - $cost,
                'interest_cents' => $cost,
            ];
        }

        return $suggested;
    }
}
