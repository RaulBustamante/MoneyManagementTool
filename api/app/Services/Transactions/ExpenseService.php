<?php

namespace App\Services\Transactions;

use App\Enums\TransactionType;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\Ledger;
use App\Models\PaymentLink;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\CategorySpendingService;
use App\Services\Cards\CardStatementService;
use App\Services\Cycles\PayCycleService;
use App\Services\Rules\PlannedClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Records and corrects everyday expenses (MOV-01 to MOV-03, MOV-06).
 */
final class ExpenseService
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly PostingFactory $_lines,
        private readonly TransactionService $_transactions,
        private readonly CardStatementService $_cards,
        private readonly CategorySpendingService $_spending,
        private readonly PayCycleService $_cycles,
        private readonly PlannedClassifier $_classifier,
    ) {}

    public function record(Ledger $ledger, ExpenseData $data, CarbonImmutable $today, ?ScheduledPayment $payment = null, ?Envelope $envelope = null): Transaction
    {
        $replay = $this->_transactions->replayOf($ledger->id, $data->clientUuid, $data->on, $data->from->id, -$data->cents);
        if ($replay !== null) {
            return $replay;
        }
        $planned = $data->planned ?? ($payment !== null || $this->plannedByDefault($ledger, $data, $today));

        return DB::transaction(function () use ($data, $payment, $envelope, $planned): Transaction {
            if ($data->installmentMonths === null) {
                return $this->_transactions->record($this->_composer->expense(
                    $data->from, $data->category, $data->cents, $data->on, $planned, $data->note, $data->clientUuid, $payment, $envelope,
                ));
            }

            $purchase = $this->_transactions->record($this->_composer->installmentPurchase(
                $data->from, $data->category, $data->cents, $data->installmentMonths, $data->on, $data->note, $planned, $data->clientUuid,
            ));
            $this->_cards->syncInstallments(
                Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('account_id', $data->from->id)->firstOrFail(),
            );

            return $purchase;
        });
    }

    /**
     * Voids the original and records the corrected version (RN-18). The commitment it paid and the
     * envelope it used carry over, so fixing an amount never leaves a bill unpaid by accident.
     */
    public function correct(Transaction $original, ExpenseData $data): Transaction
    {
        if ($original->type !== TransactionType::Expense || $original->postings()->count() !== 2) {
            throw new InvalidTransaction('Only a plain expense is edited; anything else is voided and recorded again.');
        }
        $payment = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', PaymentLink::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->select('scheduled_payment_id')->where('transaction_id', $original->id))
            ->first();
        $envelope = Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->select('envelope_id')->where('transaction_id', $original->id)->where('reason', 'spend'))
            ->first();

        return $this->_transactions->amend(
            $original,
            fn (): TransactionDraft => $this->_composer->expense(
                $data->from, $data->category, $data->cents, $data->on, $data->planned, $data->note, $data->clientUuid, $payment?->refresh(), $envelope,
            ),
            'Corrección',
        );
    }

    /** RN-13, with the amount in MXN as the caps are. */
    private function plannedByDefault(Ledger $ledger, ExpenseData $data, CarbonImmutable $today): bool
    {
        $window = $this->_cycles->window($ledger, $today);
        $left = $this->_spending->capRemaining($data->category, $window->startedOn, $today->toDateString());

        return $this->_classifier->isPlanned($data->category, $this->_lines->valueInMxn($data->from, $data->cents, $data->on), $left);
    }
}
