<?php

namespace App\Services\Cycles;

use App\Models\Account;
use App\Models\Category;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\Transaction;
use App\Services\Transactions\PayrollDeduction;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Cycles go from one pay to the next (RN-09). A new cycle starts when the pay deposit is registered;
 * until then the app shows "Hoy cobras" with the free amount of the cycle that is ending, and payments
 * due on payday belong to that ending cycle. Paydays can be moved by exception.
 */
final class PayCycleService
{
    private const SEARCH_WEEKS = 12;

    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    public function window(Ledger $ledger, CarbonImmutable $today): CycleWindow
    {
        $schedule = PaySchedule::query()->withoutGlobalScopes()->where('ledger_id', $ledger->id)->first();
        $cycle = Cycle::query()->withoutGlobalScopes()
            ->where('ledger_id', $ledger->id)
            ->whereDate('started_on', '<=', $today->toDateString())
            ->whereIn('pay_transaction_id', Transaction::query()->withoutGlobalScopes()->select('id')->whereNull('voided_at'))
            ->orderByDesc('started_on')->orderByDesc('id')
            ->first();

        // Before the first registered deposit, the cycle is assumed to start on the last payday before today,
        // so on payday itself the app still shows the ending cycle ("Hoy cobras").
        $start = $cycle !== null
            ? CarbonImmutable::parse($cycle->started_on->toDateString())
            : ($schedule !== null ? $this->previousPayday($schedule, $today) : $today);
        $next = $schedule !== null ? $this->nextPayday($schedule, $start) : null;
        $lastDay = $next?->subDay();

        return new CycleWindow(
            $start->toDateString(),
            $next?->toDateString(),
            $next !== null && $next->isSameDay($today),
            $next !== null && $next->lt($today),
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
        $schedule = PaySchedule::query()->withoutGlobalScopes()->where('ledger_id', $ledger->id)->firstOrFail();
        $account = Account::query()->withoutGlobalScopes()->findOrFail($schedule->account_id);
        $salary = Category::query()->withoutGlobalScopes()->findOrFail($schedule->category_id);

        return DB::transaction(function () use ($ledger, $schedule, $account, $salary, $netCents, $on, $deductions, $clientUuid): Cycle {
            $pay = $this->_transactions->record($this->_composer->payrollPay($account, $salary, $netCents, $on, $deductions, $clientUuid));
            $existing = Cycle::query()->withoutGlobalScopes()->where('pay_transaction_id', $pay->id)->first();
            if ($existing !== null) {
                return $existing;
            }

            $lastDay = $this->nextPayday($schedule, CarbonImmutable::parse($on))->subDay();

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
            if ($payday->gt($after) && ($found === null || $payday->lt($found))) {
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
            if ($payday->lt($before) && ($found === null || $payday->gt($found))) {
                $found = $payday;
            }
        }

        return $found ?? $before;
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
            $days[] = $moved === null ? $original : CarbonImmutable::parse($moved)->startOfDay();
        }

        return $days;
    }
}
