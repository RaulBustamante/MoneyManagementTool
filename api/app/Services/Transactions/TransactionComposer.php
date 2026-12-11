<?php

namespace App\Services\Transactions;

use App\Enums\AccountType;
use App\Enums\LedgerType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\CardStatement;
use App\Models\Category;
use App\Models\ScheduledPayment;
use App\Services\Balances\AccountBalanceService;
use App\Services\Cards\CardEnvelopeBook;
use App\Services\Fx\FxQuote;
use App\Services\Fx\FxService;
use App\Services\Ledgers\LedgerDirectory;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Turns each real-world fact into balanced postings (the table in DATA_SOURCES §2).
 * It only builds drafts; TransactionService validates and records them.
 */
final class TransactionComposer
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly CardEnvelopeBook $_cardBook,
        private readonly FxService $_fx,
        private readonly AccountBalanceService $_balances,
    ) {}

    /**
     * A purchase with debit, cash or a card. With a card the expense and the liability count today
     * and the amount goes to the card's payment envelope (RN-05).
     */
    public function expense(Account $from, Category $category, int $cents, string $on, ?bool $planned = null, ?string $note = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        $account = $this->accountLine($from, -$cents, $on);
        $envelopes = $from->type === AccountType::CreditCard
            ? [new EnvelopeLine($this->_directory->cardEnvelope($from)->id, $cents, $on, 'card_purchase')]
            : [];

        return new TransactionDraft(
            $from->ledger_id, TransactionType::Expense, $on,
            [$account, $this->categoryLine($category, -$account->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $envelopes, planned: $planned, note: $note,
        );
    }

    /**
     * "Meses sin intereses" (RN-05): full expense and liability today; the envelope only receives
     * each installment when a statement includes it (CardStatementService).
     */
    public function installmentPurchase(Account $card, Category $category, int $totalCents, int $months, string $on, ?string $description = null, ?bool $planned = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($totalCents);
        if ($card->type !== AccountType::CreditCard || $months < 2) {
            throw new InvalidTransaction('Installments need a credit card and at least two months.');
        }

        $account = $this->accountLine($card, -$totalCents, $on);

        return new TransactionDraft(
            $card->ledger_id, TransactionType::Expense, $on,
            [$account, $this->categoryLine($category, -$account->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
            planned: $planned,
            installment: new InstallmentSpec(
                $this->_directory->debtFor($card)->id, $months, $totalCents,
                Money::divide($totalCents, $months), $card->currency, $description,
            ),
        );
    }

    public function income(Account $to, Category $category, int $cents, string $on, ?string $note = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        $account = $this->accountLine($to, $cents, $on);

        return new TransactionDraft(
            $to->ledger_id, TransactionType::Income, $on,
            [$account, $this->categoryLine($category, -$account->mxnCents())],
            $clientUuid ?? (string) Str::uuid(), note: $note,
        );
    }

    /**
     * Moving money between own assets, for example the cushion to the reserve account (RN-14).
     */
    public function transfer(Account $from, Account $to, int $cents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        if ($from->ledger_id !== $to->ledger_id || $from->currency !== $to->currency
            || $from->type->isLiability() || $to->type->isLiability()) {
            throw new InvalidTransaction('A transfer moves one currency between assets of one ledger; pay debts with cardPayment or loanPayment.');
        }

        return new TransactionDraft(
            $from->ledger_id, TransactionType::Transfer, $on,
            [$this->accountLine($from, -$cents, $on), $this->accountLine($to, $cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /**
     * Paying a card is a transfer, not an expense, and it consumes its envelope first (RN-05).
     * Paying a statement only consumes purchases up to that statement's cut (RN-02).
     */
    public function cardPayment(Account $from, Account $card, int $cents, string $on, ?ScheduledPayment $statementPayment = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        if ($card->type !== AccountType::CreditCard || $from->ledger_id !== $card->ledger_id) {
            throw new InvalidTransaction('A card payment goes from an account of the same ledger to a credit card.');
        }

        $through = null;
        if ($statementPayment?->card_statement_id !== null) {
            $through = CardStatement::query()->withoutGlobalScopes()->findOrFail($statementPayment->card_statement_id)->cut_on->toDateString();
        }

        $envelope = $this->_directory->cardEnvelope($card);
        $consumed = min($cents, $this->_cardBook->available($envelope, $through));

        return new TransactionDraft(
            $card->ledger_id, TransactionType::DebtPayment, $on,
            [$this->accountLine($card, $cents, $on), $this->accountLine($from, -$cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $consumed > 0 ? [new EnvelopeLine($envelope->id, -$consumed, $on, 'card_payment', $through)] : [],
            paymentLines: $statementPayment !== null ? [new PaymentLine($statementPayment->id, $cents)] : [],
        );
    }

    /**
     * A loan is never income (RN-04): cash and liability both grow.
     */
    public function loanDisbursement(Account $to, Account $loan, int $cents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        if ($loan->type !== AccountType::Loan) {
            throw new InvalidTransaction('A disbursement needs a loan account.');
        }

        return new TransactionDraft(
            $to->ledger_id, TransactionType::LoanDisbursement, $on,
            [$this->accountLine($to, $cents, $on), $this->accountLine($loan, -$cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /**
     * Each payment separates capital, interest, VAT and insurance (RN-07).
     */
    public function loanPayment(Account $from, Account $loan, int $capitalCents, int $interestCents, int $vatCents, int $insuranceCents, string $on, ?ScheduledPayment $payment = null, ?string $clientUuid = null): TransactionDraft
    {
        $total = $capitalCents + $interestCents + $vatCents + $insuranceCents;
        $this->assertPositive($total);
        $ledgerId = $loan->ledger_id;
        $lines = [$this->accountLine($from, -$total, $on)];
        if ($capitalCents > 0) {
            $lines[] = $this->accountLine($loan, $capitalCents, $on);
        }
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Insurance, $insuranceCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $lines[] = $this->categoryLine($this->_directory->systemCategory($ledgerId, $key), $cents);
            }
        }

        return new TransactionDraft(
            $ledgerId, TransactionType::DebtPayment, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            paymentLines: $payment !== null ? [new PaymentLine($payment->id, $total)] : [],
        );
    }

    /**
     * Pay with payroll deductions, recorded before the deduction (RN-06): the net reaches the account,
     * each loan drops by its capital, the interest is an expense and salary income is the gross.
     *
     * @param  list<PayrollDeduction>  $deductions
     */
    public function payrollPay(Account $to, Category $salary, int $netCents, string $on, array $deductions = [], ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($netCents);
        $lines = [$this->accountLine($to, $netCents, $on)];
        $payments = [];
        $gross = $netCents;
        $interest = null;
        foreach ($deductions as $deduction) {
            if ($deduction->capitalCents > 0) {
                $lines[] = $this->accountLine($deduction->loan, $deduction->capitalCents, $on);
            }
            if ($deduction->interestCents > 0) {
                $interest ??= $this->_directory->systemCategory($to->ledger_id, SystemCategory::Interest);
                $lines[] = $this->categoryLine($interest, $deduction->interestCents);
            }
            $gross += $deduction->totalCents();
            if ($deduction->payment !== null) {
                $payments[] = new PaymentLine($deduction->payment->id, $deduction->totalCents());
            }
        }
        $lines[] = $this->categoryLine($salary, -$gross);

        return new TransactionDraft(
            $to->ledger_id, TransactionType::Income, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            paymentLines: $payments,
        );
    }

    /**
     * Opening balance against "Patrimonio inicial" (ONB-02). For a debt, pass what is owed.
     */
    public function openingBalance(Account $account, int $naturalCents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        $line = $this->accountLine($account, $account->type->isLiability() ? -$naturalCents : $naturalCents, $on);
        $equity = $this->_directory->systemAccount($account->ledger_id, SystemAccount::OpeningEquity);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::OpeningBalance, $on,
            [$line, new PostingLine($equity->id, null, -$line->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /**
     * Owner draw (RN-08, RN-21): two linked transactions, business profit untouched.
     *
     * @return list<TransactionDraft>
     */
    public function ownerDraw(Account $businessCash, Account $personalAccount, int $cents, string $on): array
    {
        $this->assertPositive($cents);
        $this->assertCrossLedger($businessCash, $personalAccount);
        $group = (string) Str::uuid();
        $draws = $this->_directory->systemAccount($businessCash->ledger_id, SystemAccount::OwnerDraws);
        $income = $this->_directory->systemCategory($personalAccount->ledger_id, SystemCategory::OwnerDrawIncome);

        return [
            new TransactionDraft($businessCash->ledger_id, TransactionType::OwnerDraw, $on,
                [new PostingLine($draws->id, null, $cents), new PostingLine($businessCash->id, null, -$cents)],
                (string) Str::uuid(), transferGroupId: $group),
            new TransactionDraft($personalAccount->ledger_id, TransactionType::OwnerDraw, $on,
                [new PostingLine($personalAccount->id, null, $cents), $this->categoryLine($income, -$cents)],
                (string) Str::uuid(), transferGroupId: $group),
        ];
    }

    /**
     * Capital contribution (RN-21): personal money becomes "Inversión en mi negocio".
     *
     * @return list<TransactionDraft>
     */
    public function capitalContribution(Account $personalAccount, Account $businessCash, int $cents, string $on): array
    {
        $this->assertPositive($cents);
        $this->assertCrossLedger($businessCash, $personalAccount);
        $group = (string) Str::uuid();
        $investment = $this->_directory->systemAccount($personalAccount->ledger_id, SystemAccount::BusinessInvestment);
        $contributions = $this->_directory->systemAccount($businessCash->ledger_id, SystemAccount::OwnerContributions);

        return [
            new TransactionDraft($personalAccount->ledger_id, TransactionType::CapitalContribution, $on,
                [new PostingLine($investment->id, null, $cents), new PostingLine($personalAccount->id, null, -$cents)],
                (string) Str::uuid(), transferGroupId: $group),
            new TransactionDraft($businessCash->ledger_id, TransactionType::CapitalContribution, $on,
                [new PostingLine($businessCash->id, null, $cents), new PostingLine($contributions->id, null, -$cents)],
                (string) Str::uuid(), transferGroupId: $group),
        ];
    }

    /**
     * Bank charges are expenses on the cut date (RN-07), funded from the free amount into the card envelope.
     */
    public function cardCharges(Account $card, int $interestCents, int $vatCents, int $feesCents, string $cutOn, ?string $clientUuid = null): TransactionDraft
    {
        $total = $interestCents + $vatCents + $feesCents;
        $this->assertPositive($total);
        $lines = [$this->accountLine($card, -$total, $cutOn)];
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Fees, $feesCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $lines[] = $this->categoryLine($this->_directory->systemCategory($card->ledger_id, $key), $cents);
            }
        }

        return new TransactionDraft(
            $card->ledger_id, TransactionType::CardCharges, $cutOn, $lines, $clientUuid ?? (string) Str::uuid(),
            envelopeLines: [new EnvelopeLine($this->_directory->cardEnvelope($card)->id, $total, $cutOn, 'card_charges')],
        );
    }

    /**
     * A business sale with VAT (NEG-01): collected VAT is a liability, not income.
     */
    public function businessSale(Account $cash, Category $income, int $subtotalCents, int $vatCents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($subtotalCents);
        if ($this->_directory->ledger($cash->ledger_id)->type !== LedgerType::Business) {
            throw new InvalidTransaction('Sales with VAT belong to the business ledger.');
        }
        $lines = [new PostingLine($cash->id, null, $subtotalCents + $vatCents), $this->categoryLine($income, -$subtotalCents)];
        if ($vatCents > 0) {
            $vat = $this->_directory->systemAccount($cash->ledger_id, SystemAccount::VatPayable);
            $lines[] = new PostingLine($vat->id, null, -$vatCents);
        }

        return new TransactionDraft($cash->ledger_id, TransactionType::Income, $on, $lines, $clientUuid ?? (string) Str::uuid());
    }

    /**
     * Restates a foreign-currency account at a new rate; the difference goes to "Diferencia cambiaria" (RN-10).
     */
    public function fxRevaluation(Account $account, FxQuote $quote, string $on, ?string $clientUuid = null): ?TransactionDraft
    {
        if ($account->currency === Money::BASE_CURRENCY || $quote->currency !== $account->currency) {
            throw new InvalidTransaction('Only foreign-currency accounts are revalued, with a rate of their currency.');
        }

        $balance = $this->_balances->of($account);
        $difference = Money::convert($balance['cents'], $quote->rate) - $balance['mxn'];
        if ($difference === 0) {
            return null;
        }
        $category = $this->_directory->systemCategory($account->ledger_id, SystemCategory::FxDifference);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::FxRevaluation, $on,
            [
                new PostingLine($account->id, null, 0, $account->currency, $quote->rate, $quote->on, $quote->source, $difference),
                $this->categoryLine($category, -$difference),
            ],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    private function accountLine(Account $account, int $cents, string $on): PostingLine
    {
        if ($account->currency === Money::BASE_CURRENCY) {
            return new PostingLine($account->id, null, $cents);
        }

        $quote = $this->_fx->quote($account->currency, $on, $this->_directory->ownerOf($account->ledger_id))
            ?? throw new InvalidTransaction("There is no {$account->currency} rate on or before {$on}.");

        return new PostingLine($account->id, null, $cents, $account->currency, $quote->rate, $quote->on, $quote->source, Money::convert($cents, $quote->rate));
    }

    private function categoryLine(Category $category, int $mxnCents): PostingLine
    {
        return new PostingLine(null, $category->id, $mxnCents);
    }

    private function assertPositive(int $cents): void
    {
        if ($cents <= 0) {
            throw new InvalidTransaction('Amounts are positive; the direction comes from the operation.');
        }
    }

    private function assertCrossLedger(Account $businessCash, Account $personalAccount): void
    {
        $business = $this->_directory->ledger($businessCash->ledger_id);
        $personal = $this->_directory->ledger($personalAccount->ledger_id);
        if ($business->type !== LedgerType::Business || $personal->type !== LedgerType::Personal
            || $business->user_id !== $personal->user_id
            || $businessCash->currency !== Money::BASE_CURRENCY || $personalAccount->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Owner draws and contributions link the MXN accounts of one owner\'s business and personal ledgers.');
        }
    }
}
