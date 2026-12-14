<?php

namespace App\Services\Business;

use App\Enums\AccountNature;
use App\Enums\CategoryKind;
use App\Enums\EnvelopeType;
use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\EnvelopeEntry;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * What the business has, what belongs to the tax office and what can be drawn (NEG-01, NEG-02).
 * Collected VAT is never income and the tax reserve is never available.
 */
final class BusinessSummary
{
    /**
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array<string, int|array<string, int>>
     */
    public function build(Ledger $ledger, array $balances, CarbonImmutable $today): array
    {
        [$cash, $vatDue] = $this->cashAndVat($ledger->id, $balances);
        $incomeTax = max($this->incomeTaxReserve($ledger->id), 0);
        $pending = $this->pendingThisMonth($ledger->id, $today);
        // VAT in favor (more creditable than collected) is not money in the bank, so it never adds up here.
        $reserve = max($vatDue, 0) + $incomeTax;
        $month = $this->month($ledger->id, $today);

        return [
            'cash_cents' => $cash,
            'vat_due_cents' => $vatDue,
            'income_tax_cents' => $incomeTax,
            'tax_reserve_cents' => $reserve,
            'pending_payments_cents' => $pending,
            'available_cents' => max($cash - $reserve - $pending, 0),
            'income_tax_bp' => $ledger->income_tax_bp,
            'month_collected_cents' => $month['collected'],
            'month_expenses_cents' => $month['expenses'],
            'month_profit_cents' => $month['collected'] - $month['expenses'],
            'split' => $this->split($ledger, $month['collected'], $today),
        ];
    }

    /**
     * What was collected in the month, once taxes are out of it, as the owner decided to split it: own
     * pay, profit and operation (NEG-03). It is a guide; what can really be drawn is still the cash
     * that is not committed.
     *
     * @return array<string, int>
     */
    private function split(Ledger $ledger, int $collected, CarbonImmutable $today): array
    {
        $base = max($collected - Money::basisPoints($collected, $ledger->income_tax_bp), 0);
        [$draw, $profit, $operation] = Money::splitByBasisPoints($base, [
            $ledger->owner_draw_bp, $ledger->profit_bp, 10000 - $ledger->owner_draw_bp - $ledger->profit_bp,
        ]);

        return [
            'owner_draw_bp' => $ledger->owner_draw_bp,
            'profit_bp' => $ledger->profit_bp,
            'base_cents' => $base,
            'draw_cents' => $draw,
            'profit_cents' => $profit,
            'operation_cents' => $operation,
            'drawn_cents' => $this->drawnThisMonth($ledger->id, $today),
        ];
    }

    private function drawnThisMonth(int $ledgerId, CarbonImmutable $today): int
    {
        return (int) Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'postings.account_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNull('t.voided_at')
            ->where('t.type', TransactionType::OwnerDraw->value)
            ->where('a.system_key', SystemAccount::OwnerDraws->value)
            ->whereBetween('t.occurred_on', [$today->startOfMonth()->toDateString(), $today->toDateString().' 23:59:59'])
            ->sum('postings.amount_mxn_cents');
    }

    /**
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array{0: int, 1: int}
     */
    private function cashAndVat(int $ledgerId, array $balances): array
    {
        $cash = 0;
        $vatDue = 0;
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNull('archived_at')
            ->get(['id', 'type', 'system_key']);
        foreach ($accounts as $account) {
            $mxn = $balances[$account->id]['mxn'] ?? 0;
            if ($account->system_key === SystemAccount::VatPayable) {
                $vatDue = -$mxn;
            } elseif ($account->system_key === null && $account->type->nature() === AccountNature::Asset) {
                $cash += $mxn;
            }
        }

        return [$cash, $vatDue];
    }

    private function incomeTaxReserve(int $ledgerId): int
    {
        return (int) EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->join('envelopes as e', 'e.id', '=', 'envelope_entries.envelope_id')
            ->where('envelope_entries.ledger_id', $ledgerId)
            ->where('e.type', EnvelopeType::Tax->value)
            ->sum('envelope_entries.amount_cents');
    }

    private function pendingThisMonth(int $ledgerId, CarbonImmutable $today): int
    {
        return (int) ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereDate('due_on', '<=', $today->endOfMonth()->toDateString())
            ->selectRaw('SUM(amount_cents - paid_cents) AS cents')
            ->value('cents');
    }

    /**
     * Sales and expenses of the month, without VAT and before income tax. Owner draws and
     * contributions never touch the profit (RN-08).
     *
     * @return array{collected: int, expenses: int}
     */
    private function month(int $ledgerId, CarbonImmutable $today): array
    {
        $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('categories as c', 'c.id', '=', 'postings.category_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNull('t.voided_at')
            ->whereIn('t.type', [TransactionType::Income->value, TransactionType::Expense->value])
            ->where(fn ($q) => $q->whereNull('c.system_key')->orWhere('c.system_key', '!=', SystemCategory::IncomeTax->value))
            ->whereBetween('t.occurred_on', [$today->startOfMonth()->toDateString(), $today->toDateString().' 23:59:59'])
            ->groupBy('c.kind')
            ->selectRaw('c.kind AS category_kind, SUM(postings.amount_mxn_cents) AS cents')
            ->pluck('cents', 'category_kind');

        return [
            'collected' => -(int) ($rows[CategoryKind::Income->value] ?? 0),
            'expenses' => (int) ($rows[CategoryKind::Expense->value] ?? 0),
        ];
    }
}
