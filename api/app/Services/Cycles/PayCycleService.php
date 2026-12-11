<?php

namespace App\Services\Cycles;

use App\Models\Account;
use App\Models\Category;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Transactions\PayrollDeduction;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Cycles go from one pay to the next (RN-09). A new cycle starts when the pay deposit is registered;
 * until then the app shows "Hoy cobras" with the free amount of the cycle that is ending, and payments
 * due on payday belong to that ending cycle. Paydays can be moved by exception; a pay that arrives a
 * few days early moves its payday by itself. All dates are compared as calendar days in the user's
 * time zone (D-16).
 */
final class PayCycleService
{
    private const SEARCH_WEEKS = 12;

    private const EARLY_PAY_DAYS = 3;

    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    public function window(Ledger $ledger, CarbonImmutable $today): CycleWindow
    {
        $today = $today->startOfDay();
        $schedule = PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->first();
        $cycle = Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->whereDate('started_on', '<=', $today->toDateString())
            ->whereIn('pay_transaction_id', Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->whereNull('voided_at'))
            ->orderByDesc('started_on')->orderByDesc('id')
            ->first();

        // Before the first registered deposit, the cycle is assumed to start on the last payday before today,
        // so on payday itself the app still shows the ending cycle ("Hoy cobras").
        $start = $cycle !== null
            ? $this->day($cycle->started_on->toDateString(), $today)
            : ($schedule !== null ? $this->previousPayday($schedule, $today) : $today);
        $next = $schedule !== null ? $this->nextPayday($schedule, $start) : null;
        $lastDay = $next?->subDay();

        return new CycleWindow(
            $start->toDateString(),
            $next?->toDateString(),
            $next !== null && $next->toDateString() === $today->toDateString(),
            $next !== null && $next->toDateString() < $today->toDateString(),
            $cycle?->id,
            $lastDay === null ? null : (int) $lastDay->isoFormat('GGGG'),
            $lastDay?->isoWeek(),
        );
    }

    /**
     * Registers the pay deposit (with payroll deductions, RN-06) and starts the new cycle.
     *
     * @param  list<PayrollDeduction>  $deductions
     */
    public function recordPayDeposit(Ledger $ledger, int $netCents, string $on, array $deductions = [], ?string $clientUuid = null): Cycle
    {
        $schedule = PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->firstOrFail();
        $account = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($schedule->account_id);
        $salary = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($schedule->category_id);

        return DB::transaction(function () use ($ledger, $schedule, $account, $salary, $netCents, $on, $deductions, $clientUuid): Cycle {
            $pay = $this->_transactions->record($this->_composer->payrollPay($account, $salary, $netCents, $on, $deductions, $clientUuid));
            $existing = Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('pay_transaction_id', $pay->id)->first();
            if ($existing !== null) {
                return $existing;
            }

            $paidOn = CarbonImmutable::parse($on)->startOfDay();
            $this->moveEarlyPayday($schedule, $paidOn);
            $lastDay = $this->nextPayday($schedule, $paidOn)->subDay();

            return Cycle::create([
                'ledger_id' => $ledger->id,
                'pay_transaction_id' => $pay->id,
                'started_on' => $on,
                'iso_year' => (int) $lastDay->isoFormat('GGGG'),
                'iso_week' => $lastDay->isoWeek(),
            ]);
        });
    }

    /** First payday strictly after the date, honoring moved paydays. */
    public function nextPayday(PaySchedule $schedule, CarbonImmutable $after): CarbonImmutable
    {
        $found = null;
        foreach ($this->paydaysAround($schedule, $after) as $payday) {
            if ($payday->toDateString() > $after->toDateString() && ($found === null || $payday->lt($found))) {
                $found = $payday;
            }
        }

        return $found ?? throw new \RuntimeException('No payday found in the search window.');
    }

    /** Latest payday strictly before the date, honoring moved paydays. */
    public function previousPayday(PaySchedule $schedule, CarbonImmutable $before): CarbonImmutable
    {
        $found = null;
        foreach ($this->paydaysAround($schedule, $before) as $payday) {
            if ($payday->toDateString() < $before->toDateString() && ($found === null || $payday->gt($found))) {
                $found = $payday;
            }
        }

        return $found ?? $before;
    }

    /**
     * A pay that arrives up to three days before its scheduled payday moves that payday, so the cycle
     * keeps its normal length instead of lasting one day (MOT-05).
     */
    private function moveEarlyPayday(PaySchedule $schedule, CarbonImmutable $paidOn): void
    {
        $original = $paidOn->addDays(($schedule->weekday - $paidOn->dayOfWeekIso + 7) % 7);
        $days = (int) $paidOn->diffInDays($original);
        if ($days === 0 || $days > self::EARLY_PAY_DAYS) {
            return;
        }

        $exceptions = $schedule->exceptions ?? [];
        $exceptions[$original->toDateString()] = $paidOn->toDateString();
        $schedule->forceFill(['exceptions' => $exceptions])->save();
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function paydaysAround(PaySchedule $schedule, CarbonImmutable $date): array
    {
        $from = $date->startOfDay()->subWeeks(self::SEARCH_WEEKS / 2);
        $original = $from->addDays(($schedule->weekday - $from->dayOfWeekIso + 7) % 7);
        $exceptions = $schedule->exceptions ?? [];
        $days = [];
        for ($i = 0; $i < self::SEARCH_WEEKS; $i++, $original = $original->addWeek()) {
            $moved = $exceptions[$original->toDateString()] ?? null;
            $days[] = $moved === null ? $original : $this->day($moved, $date);
        }

        return $days;
    }

    private function day(string $date, CarbonImmutable $reference): CarbonImmutable
    {
        return CarbonImmutable::parse($date, $reference->getTimezone())->startOfDay();
    }
}
