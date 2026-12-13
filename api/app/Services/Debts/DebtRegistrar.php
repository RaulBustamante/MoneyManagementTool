<?php

namespace App\Services\Debts;

use App\Enums\DebtType;
use App\Models\Account;
use App\Models\Debt;
use App\Models\InstallmentPlan;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Agenda\AgendaService;
use App\Services\Agenda\ScheduleData;
use App\Services\Ledgers\DebtService;
use App\Services\Transactions\DebtComposer;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Adds a debt with everything it brings along: its balance, its installments in the agenda and the
 * purchases without interest that a card already carries (COM-01, COM-03, COM-04).
 */
final class DebtRegistrar
{
    public function __construct(
        private readonly DebtService $_debts,
        private readonly AgendaService $_agenda,
        private readonly TransactionComposer $_composer,
        private readonly DebtComposer $_loans,
        private readonly TransactionService $_transactions,
    ) {}

    public function register(Ledger $ledger, DebtRegistration $data, CarbonImmutable $today): Debt
    {
        return DB::transaction(function () use ($ledger, $data, $today): Debt {
            $debt = $this->_debts->open($ledger, $data->type, $data->name, [
                'creditor' => $data->creditor,
                'currency' => $data->currency,
                'ordinary_rate' => $data->ordinaryRate,
                'cat' => $data->cat,
                'original_cents' => $data->originalCents,
                'payroll_deducted' => $data->payrollDeducted,
                // Without a rate nobody can tell capital from interest, so the balance is an estimate (RN-06).
                'balance_is_estimate' => $data->type !== DebtType::CreditCard && $data->ordinaryRate === null,
            ]);
            $this->bookBalance($debt, $data);

            if (! $debt->isCreditCard() && $data->installmentCents !== null && $data->nextDueOn !== null) {
                $this->_agenda->schedule($ledger, new ScheduleData(
                    dueOn: $data->nextDueOn,
                    amountCents: $data->installmentCents,
                    debtId: $debt->id,
                    currency: $data->currency,
                    essential: true, // the minimum of a debt is essential spending (RN-16)
                    payrollDeducted: $data->payrollDeducted,
                    recurrence: $data->recurrence,
                    firstSequence: $data->installmentNumber ?? 1,
                    sequenceTotal: $data->installmentTotal,
                ), $today);
            }

            return $debt;
        });
    }

    private function bookBalance(Debt $debt, DebtRegistration $data): void
    {
        if ($data->balanceCents === 0) {
            return;
        }

        $account = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($debt->account_id);
        if ($data->receivedIntoAccountId !== null) {
            $to = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($data->receivedIntoAccountId);
            $this->_transactions->record($this->_loans->loanDisbursement($to, $account, $data->balanceCents, $data->on));

            return;
        }

        $opening = $this->_transactions->record($this->_composer->openingBalance($account, $data->balanceCents, $data->on));
        foreach ($data->installmentPlans as $plan) {
            // The opening balance already includes what is left of it: only future installments are set aside.
            InstallmentPlan::create([
                'ledger_id' => $debt->ledger_id,
                'debt_id' => $debt->id,
                'purchase_transaction_id' => $opening->id,
                'description' => $plan['description'],
                'total_cents' => $plan['total_cents'],
                'monthly_cents' => Money::divide($plan['total_cents'], $plan['months']),
                'months' => $plan['months'],
                'billed_count' => $plan['billed'],
                'prior_count' => $plan['billed'],
                'currency' => $debt->currency,
            ]);
        }
    }
}
