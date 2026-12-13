<?php

namespace App\Services\Transactions;

use App\Enums\AccountType;
use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\CardStatement;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Ledgers\LedgerDirectory;
use Illuminate\Support\Str;

/**
 * Drafts for cards and loans: what they lend, what is paid and what they charge (RN-04, RN-05, RN-07).
 */
final class DebtComposer
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly PostingFactory $_lines,
    ) {}

    /**
     * Paying a card is a transfer, not an expense, and it consumes its envelope first (RN-05).
     * The money goes to the card's unpaid statements, oldest first (or to the one given), and each
     * part only consumes purchases up to that statement's cut (RN-02, D-19); what is left over is a
     * loose payment that consumes the oldest purchases. Consumption is stored as requested and capped
     * when the envelope is replayed, so a forgotten purchase registered later still matches.
     */
    public function cardPayment(Account $from, Account $card, int $cents, string $on, ?ScheduledPayment $statementPayment = null, ?string $clientUuid = null): TransactionDraft
    {
        TransactionRules::positive($cents);
        TransactionRules::asset($from);
        if ($card->type !== AccountType::CreditCard || $from->ledger_id !== $card->ledger_id) {
            throw new InvalidTransaction('A card payment goes from an account of the same ledger to a credit card.');
        }
        if ($from->currency !== $card->currency) {
            throw new InvalidTransaction('Payments between currencies are not supported yet.');
        }

        $debt = $this->_directory->debtFor($card);
        $statements = $statementPayment !== null
            ? [TransactionRules::commitment($statementPayment, $debt->id, statement: true)]
            : $this->openStatementPayments($debt->id);
        $cuts = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', array_map(fn (ScheduledPayment $p) => $p->card_statement_id, $statements))
            ->pluck('cut_on', 'id');

        $envelope = $this->_directory->cardEnvelope($card);
        $envelopeLines = [];
        $paymentLines = [];
        $left = $cents;
        foreach ($statements as $payment) {
            $part = min($left, $payment->remainingCents());
            if ($part <= 0) {
                continue;
            }
            $cut = substr((string) $cuts[$payment->card_statement_id], 0, 10);
            $paymentLines[] = new PaymentLine($payment->id, $part);
            $envelopeLines[] = new EnvelopeLine($envelope->id, -$part, $on, 'card_payment', $cut);
            $left -= $part;
        }
        if ($left > 0) {
            $envelopeLines[] = new EnvelopeLine($envelope->id, -$left, $on, 'card_payment');
        }

        return new TransactionDraft(
            $card->ledger_id, TransactionType::DebtPayment, $on,
            [$this->_lines->account($card, $cents, $on), $this->_lines->account($from, -$cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $envelopeLines,
            paymentLines: $paymentLines,
        );
    }

    /**
     * A loan is never income (RN-04): cash and liability both grow.
     */
    public function loanDisbursement(Account $to, Account $loan, int $cents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        TransactionRules::positive($cents);
        TransactionRules::asset($to);
        if ($loan->type !== AccountType::Loan || $to->currency !== $loan->currency) {
            throw new InvalidTransaction('A disbursement goes from a loan to an asset account in the same currency.');
        }

        return new TransactionDraft(
            $to->ledger_id, TransactionType::LoanDisbursement, $on,
            [$this->_lines->account($to, $cents, $on), $this->_lines->account($loan, -$cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /**
     * Each payment separates capital, interest, VAT and insurance (RN-07). What it takes from an
     * envelope is decided by DebtPaymentService.
     */
    public function loanPayment(Account $from, Account $loan, int $capitalCents, int $interestCents, int $vatCents, int $insuranceCents, string $on, ?ScheduledPayment $payment = null, ?string $clientUuid = null): TransactionDraft
    {
        $total = $capitalCents + $interestCents + $vatCents + $insuranceCents;
        TransactionRules::positive($total);
        TransactionRules::asset($from);
        if ($loan->type !== AccountType::Loan || $from->ledger_id !== $loan->ledger_id || $from->currency !== $loan->currency) {
            throw new InvalidTransaction('A loan payment goes from an asset account to a loan of the same ledger and currency.');
        }
        $debt = $this->_directory->debtFor($loan);
        $ledgerId = $loan->ledger_id;

        $accountLines = [$this->_lines->account($from, -$total, $on)];
        if ($capitalCents > 0) {
            $accountLines[] = $this->_lines->account($loan, $capitalCents, $on);
        }
        $parts = [];
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Insurance, $insuranceCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $parts[] = [$this->_directory->systemCategory($ledgerId, $key), $cents];
            }
        }
        $lines = array_merge($accountLines, $this->_lines->categories($accountLines, $parts));

        return new TransactionDraft(
            $ledgerId, TransactionType::DebtPayment, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            paymentLines: $payment === null ? [] : [new PaymentLine(TransactionRules::commitment($payment, $debt->id)->id, $total)],
        );
    }

    /**
     * Bank charges are expenses on the cut date (RN-07), funded from the free amount into the card envelope.
     */
    public function cardCharges(Account $card, int $interestCents, int $vatCents, int $feesCents, string $cutOn, ?string $clientUuid = null): TransactionDraft
    {
        $total = $interestCents + $vatCents + $feesCents;
        TransactionRules::positive($total);
        if ($card->type !== AccountType::CreditCard) {
            throw new InvalidTransaction('Card charges belong to a credit card.');
        }
        $accountLines = [$this->_lines->account($card, -$total, $cutOn)];
        $parts = [];
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Fees, $feesCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $parts[] = [$this->_directory->systemCategory($card->ledger_id, $key), $cents];
            }
        }

        return new TransactionDraft(
            $card->ledger_id, TransactionType::CardCharges, $cutOn,
            array_merge($accountLines, $this->_lines->categories($accountLines, $parts)),
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: [new EnvelopeLine($this->_directory->cardEnvelope($card)->id, $total, $cutOn, 'card_charges')],
        );
    }

    /**
     * @return list<ScheduledPayment>
     */
    private function openStatementPayments(int $debtId): array
    {
        return ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debtId)
            ->whereNotNull('card_statement_id')
            ->whereNull('superseded_by_statement_id')
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->orderBy('due_on')->orderBy('id')
            ->get()->all();
    }
}
