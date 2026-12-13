<?php

namespace App\Services\Transactions;

use App\Enums\AccountNature;
use App\Enums\AccountType;
use App\Enums\LedgerType;
use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\CardStatement;
use App\Models\Category;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use App\Services\Fx\FxQuote;
use App\Services\Fx\FxService;
use App\Services\Ledgers\LedgerDirectory;
use App\Support\Money;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Turns each real-world fact into balanced postings (the table in DATA_SOURCES §2).
 * It only builds drafts; TransactionService validates and records them.
 */
final class TransactionComposer
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly FxService $_fx,
        private readonly AccountBalanceService $_balances,
    ) {}

    /**
     * A purchase with debit, cash or a card. With a card the expense and the liability count today
     * and the amount goes to the card's payment envelope (RN-05). It can pay a commitment of the
     * agenda and take money set aside in an envelope, so nothing counts twice (RN-01).
     */
    public function expense(Account $from, Category $category, int $cents, string $on, ?bool $planned = null, ?string $note = null, ?string $clientUuid = null, ?ScheduledPayment $payment = null, ?Envelope $fromEnvelope = null): TransactionDraft
    {
        $this->assertPositive($cents);
        $account = $this->accountLine($from, -$cents, $on);
        $envelopes = [];
        if ($from->type === AccountType::CreditCard) {
            $envelopes[] = new EnvelopeLine($this->_directory->cardEnvelope($from)->id, $cents, $on, 'card_purchase');
        } elseif ($from->type->nature() !== AccountNature::Asset) {
            throw new InvalidTransaction('An expense is paid from an asset account or a credit card.');
        }
        if ($fromEnvelope !== null) {
            $envelopes[] = $this->envelopeDraw($fromEnvelope, -$account->mxnCents(), $on);
        }

        return new TransactionDraft(
            $from->ledger_id, TransactionType::Expense, $on,
            [$account, new PostingLine(null, $category->id, -$account->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $envelopes,
            paymentLines: $payment === null ? [] : [new PaymentLine($this->agendaPayment($payment, null)->id, $cents)],
            planned: $planned, note: $note,
        );
    }

    /**
     * "Meses sin intereses" (RN-05): full expense and liability today; the envelope only receives
     * each installment when a statement includes it (CardStatementService::syncInstallments).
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
            [$account, new PostingLine(null, $category->id, -$account->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
            planned: $planned, note: $description,
            installment: new InstallmentSpec(
                $this->_directory->debtFor($card)->id, $months, $totalCents,
                Money::divide($totalCents, $months), $card->currency, $description,
            ),
        );
    }

    public function income(Account $to, Category $category, int $cents, string $on, ?string $note = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        $this->assertAsset($to);
        $account = $this->accountLine($to, $cents, $on);

        return new TransactionDraft(
            $to->ledger_id, TransactionType::Income, $on,
            [$account, new PostingLine(null, $category->id, -$account->mxnCents())],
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
            || $from->type->nature() !== AccountNature::Asset || $to->type->nature() !== AccountNature::Asset) {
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
     * The money goes to the card's unpaid statements, oldest first (or to the one given), and each
     * part only consumes purchases up to that statement's cut (RN-02, D-19); what is left over is a
     * loose payment that consumes the oldest purchases. Consumption is stored as requested and capped
     * when the envelope is replayed, so a forgotten purchase registered later still matches.
     */
    public function cardPayment(Account $from, Account $card, int $cents, string $on, ?ScheduledPayment $statementPayment = null, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($cents);
        $this->assertAsset($from);
        if ($card->type !== AccountType::CreditCard || $from->ledger_id !== $card->ledger_id) {
            throw new InvalidTransaction('A card payment goes from an account of the same ledger to a credit card.');
        }
        if ($from->currency !== $card->currency) {
            throw new InvalidTransaction('Payments between currencies are not supported yet.');
        }

        $debt = $this->_directory->debtFor($card);
        $statements = $statementPayment !== null
            ? [$this->agendaPayment($statementPayment, $debt->id, statement: true)]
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
            [$this->accountLine($card, $cents, $on), $this->accountLine($from, -$cents, $on)],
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
        $this->assertPositive($cents);
        $this->assertAsset($to);
        if ($loan->type !== AccountType::Loan || $to->currency !== $loan->currency) {
            throw new InvalidTransaction('A disbursement goes from a loan to an asset account in the same currency.');
        }

        return new TransactionDraft(
            $to->ledger_id, TransactionType::LoanDisbursement, $on,
            [$this->accountLine($to, $cents, $on), $this->accountLine($loan, -$cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /**
     * Each payment separates capital, interest, VAT and insurance (RN-07). It can take money set
     * aside for the debt (for example the extra-payment envelope).
     */
    public function loanPayment(Account $from, Account $loan, int $capitalCents, int $interestCents, int $vatCents, int $insuranceCents, string $on, ?ScheduledPayment $payment = null, ?string $clientUuid = null, ?Envelope $fromEnvelope = null): TransactionDraft
    {
        $total = $capitalCents + $interestCents + $vatCents + $insuranceCents;
        $this->assertPositive($total);
        $this->assertAsset($from);
        if ($loan->type !== AccountType::Loan || $from->ledger_id !== $loan->ledger_id || $from->currency !== $loan->currency) {
            throw new InvalidTransaction('A loan payment goes from an asset account to a loan of the same ledger and currency.');
        }
        $debt = $this->_directory->debtFor($loan);
        $ledgerId = $loan->ledger_id;

        $accountLines = [$this->accountLine($from, -$total, $on)];
        if ($capitalCents > 0) {
            $accountLines[] = $this->accountLine($loan, $capitalCents, $on);
        }
        $parts = [];
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Insurance, $insuranceCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $parts[] = [$this->_directory->systemCategory($ledgerId, $key), $cents];
            }
        }
        $lines = array_merge($accountLines, $this->categoryLines($accountLines, $parts));

        return new TransactionDraft(
            $ledgerId, TransactionType::DebtPayment, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $fromEnvelope === null ? [] : [$this->envelopeDraw($fromEnvelope, -$accountLines[0]->mxnCents(), $on)],
            paymentLines: $payment === null ? [] : [new PaymentLine($this->agendaPayment($payment, $debt->id)->id, $total)],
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
        $this->assertAsset($to);
        if ($to->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Pay is recorded in MXN.');
        }
        $lines = [$this->accountLine($to, $netCents, $on)];
        $payments = [];
        $gross = $netCents;
        $interest = null;
        foreach ($deductions as $deduction) {
            if ($deduction->loan->type !== AccountType::Loan || $deduction->loan->ledger_id !== $to->ledger_id || $deduction->loan->currency !== Money::BASE_CURRENCY) {
                throw new InvalidTransaction('A payroll deduction pays an MXN loan of the same ledger.');
            }
            if ($deduction->capitalCents > 0) {
                $lines[] = $this->accountLine($deduction->loan, $deduction->capitalCents, $on);
            }
            if ($deduction->interestCents > 0) {
                $interest ??= $this->_directory->systemCategory($to->ledger_id, SystemCategory::Interest);
                $lines[] = new PostingLine(null, $interest->id, $deduction->interestCents);
            }
            $gross += $deduction->totalCents();
            if ($deduction->payment !== null) {
                $debt = $this->_directory->debtFor($deduction->loan);
                $payments[] = new PaymentLine($this->agendaPayment($deduction->payment, $debt->id)->id, $deduction->totalCents());
            }
        }
        $lines[] = new PostingLine(null, $salary->id, -$gross);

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
     * A client uuid makes retries safe: both sides derive their own uuid from it.
     *
     * @return list<TransactionDraft>
     */
    public function ownerDraw(Account $businessCash, Account $personalAccount, int $cents, string $on, ?string $clientUuid = null): array
    {
        $this->assertPositive($cents);
        $this->assertCrossLedger($businessCash, $personalAccount);
        [$group, $businessUuid, $personalUuid] = $this->groupUuids($clientUuid);
        $draws = $this->_directory->systemAccount($businessCash->ledger_id, SystemAccount::OwnerDraws);
        $income = $this->_directory->systemCategory($personalAccount->ledger_id, SystemCategory::OwnerDrawIncome);

        return [
            new TransactionDraft($businessCash->ledger_id, TransactionType::OwnerDraw, $on,
                [new PostingLine($draws->id, null, $cents), new PostingLine($businessCash->id, null, -$cents)],
                $businessUuid, transferGroupId: $group),
            new TransactionDraft($personalAccount->ledger_id, TransactionType::OwnerDraw, $on,
                [new PostingLine($personalAccount->id, null, $cents), new PostingLine(null, $income->id, -$cents)],
                $personalUuid, transferGroupId: $group),
        ];
    }

    /**
     * Capital contribution (RN-21): personal money becomes "Inversión en mi negocio".
     *
     * @return list<TransactionDraft>
     */
    public function capitalContribution(Account $personalAccount, Account $businessCash, int $cents, string $on, ?string $clientUuid = null): array
    {
        $this->assertPositive($cents);
        $this->assertCrossLedger($businessCash, $personalAccount);
        [$group, $businessUuid, $personalUuid] = $this->groupUuids($clientUuid);
        $investment = $this->_directory->systemAccount($personalAccount->ledger_id, SystemAccount::BusinessInvestment);
        $contributions = $this->_directory->systemAccount($businessCash->ledger_id, SystemAccount::OwnerContributions);

        return [
            new TransactionDraft($personalAccount->ledger_id, TransactionType::CapitalContribution, $on,
                [new PostingLine($investment->id, null, $cents), new PostingLine($personalAccount->id, null, -$cents)],
                $personalUuid, transferGroupId: $group),
            new TransactionDraft($businessCash->ledger_id, TransactionType::CapitalContribution, $on,
                [new PostingLine($businessCash->id, null, $cents), new PostingLine($contributions->id, null, -$cents)],
                $businessUuid, transferGroupId: $group),
        ];
    }

    /**
     * Bank charges are expenses on the cut date (RN-07), funded from the free amount into the card envelope.
     */
    public function cardCharges(Account $card, int $interestCents, int $vatCents, int $feesCents, string $cutOn, ?string $clientUuid = null): TransactionDraft
    {
        $total = $interestCents + $vatCents + $feesCents;
        $this->assertPositive($total);
        if ($card->type !== AccountType::CreditCard) {
            throw new InvalidTransaction('Card charges belong to a credit card.');
        }
        $accountLines = [$this->accountLine($card, -$total, $cutOn)];
        $parts = [];
        foreach ([[SystemCategory::Interest, $interestCents], [SystemCategory::InterestVat, $vatCents], [SystemCategory::Fees, $feesCents]] as [$key, $cents]) {
            if ($cents > 0) {
                $parts[] = [$this->_directory->systemCategory($card->ledger_id, $key), $cents];
            }
        }

        return new TransactionDraft(
            $card->ledger_id, TransactionType::CardCharges, $cutOn,
            array_merge($accountLines, $this->categoryLines($accountLines, $parts)),
            $clientUuid ?? (string) Str::uuid(),
            envelopeLines: [new EnvelopeLine($this->_directory->cardEnvelope($card)->id, $total, $cutOn, 'card_charges')],
        );
    }

    /**
     * A business sale (NEG-01): collected VAT is a liability, not income. VAT withheld by the customer
     * lowers what is owed; income tax withheld is an asset to credit later. The income tax estimated on
     * the sale, minus what was already withheld, is set aside with it (NEG-02).
     */
    public function businessSale(Account $cash, Category $income, int $subtotalCents, int $vatCents, string $on, ?string $clientUuid = null, int $vatWithheldCents = 0, int $incomeTaxWithheldCents = 0, ?string $note = null): TransactionDraft
    {
        $this->assertPositive($subtotalCents);
        $ledger = $this->assertBusinessCash($cash);
        if ($vatWithheldCents > $vatCents || $vatWithheldCents + $incomeTaxWithheldCents >= $subtotalCents + $vatCents) {
            throw new InvalidTransaction('Withholdings cannot exceed the tax they come from or the whole sale.');
        }

        $lines = [
            new PostingLine($cash->id, null, $subtotalCents + $vatCents - $vatWithheldCents - $incomeTaxWithheldCents),
            new PostingLine(null, $income->id, -$subtotalCents),
        ];
        if ($vatCents - $vatWithheldCents > 0) {
            $vat = $this->_directory->systemAccount($cash->ledger_id, SystemAccount::VatPayable);
            $lines[] = new PostingLine($vat->id, null, $vatWithheldCents - $vatCents);
        }
        if ($incomeTaxWithheldCents > 0) {
            $withheld = $this->_directory->systemAccount($cash->ledger_id, SystemAccount::IncomeTaxWithheld);
            $lines[] = new PostingLine($withheld->id, null, $incomeTaxWithheldCents);
        }
        $estimate = Money::basisPoints($subtotalCents, $ledger->income_tax_bp) - $incomeTaxWithheldCents;

        return new TransactionDraft(
            $cash->ledger_id, TransactionType::Income, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $estimate === 0 ? [] : [new EnvelopeLine($this->_directory->taxEnvelope($cash->ledger_id)->id, $estimate, $on, 'income_tax')],
            note: $note,
        );
    }

    /**
     * A business expense with its creditable VAT (NEG-01): the VAT paid lowers the VAT owed, so profit
     * and net VAT come out of the same postings.
     */
    public function businessExpense(Account $cash, Category $category, int $subtotalCents, int $vatCents, string $on, ?string $note = null, ?string $clientUuid = null, ?ScheduledPayment $payment = null): TransactionDraft
    {
        $this->assertPositive($subtotalCents);
        $this->assertBusinessCash($cash);
        $total = $subtotalCents + $vatCents;
        $lines = [new PostingLine($cash->id, null, -$total), new PostingLine(null, $category->id, $subtotalCents)];
        if ($vatCents > 0) {
            $lines[] = new PostingLine($this->_directory->systemAccount($cash->ledger_id, SystemAccount::VatPayable)->id, null, $vatCents);
        }

        return new TransactionDraft(
            $cash->ledger_id, TransactionType::Expense, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            paymentLines: $payment === null ? [] : [new PaymentLine($this->agendaPayment($payment, null)->id, $total)],
            planned: true, note: $note,
        );
    }

    /**
     * Paying taxes: VAT settles the liability and income tax is an expense that uses its envelope.
     */
    public function taxPayment(Account $cash, int $vatCents, int $incomeTaxCents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        $this->assertPositive($vatCents + $incomeTaxCents);
        $this->assertBusinessCash($cash);
        $lines = [new PostingLine($cash->id, null, -$vatCents - $incomeTaxCents)];
        if ($vatCents > 0) {
            $lines[] = new PostingLine($this->_directory->systemAccount($cash->ledger_id, SystemAccount::VatPayable)->id, null, $vatCents);
        }
        if ($incomeTaxCents > 0) {
            $lines[] = new PostingLine(null, $this->_directory->systemCategory($cash->ledger_id, SystemCategory::IncomeTax)->id, $incomeTaxCents);
        }

        return new TransactionDraft(
            $cash->ledger_id, TransactionType::Expense, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            envelopeLines: $incomeTaxCents === 0 ? [] : [new EnvelopeLine($this->_directory->taxEnvelope($cash->ledger_id)->id, -$incomeTaxCents, $on, 'tax_payment')],
            planned: true,
        );
    }

    /**
     * Matches an account to what the bank says (CTA-04): the difference is booked with its reason,
     * never typed over the balance. The amount is what the natural balance changes by.
     */
    public function adjustment(Account $account, int $naturalDifferenceCents, string $on, ?string $reason = null, ?string $clientUuid = null): TransactionDraft
    {
        if ($naturalDifferenceCents === 0) {
            throw new InvalidTransaction('There is nothing to adjust.');
        }
        $line = $this->accountLine($account, $account->type->isLiability() ? -$naturalDifferenceCents : $naturalDifferenceCents, $on);
        $category = $this->_directory->systemCategory($account->ledger_id, SystemCategory::Adjustments);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::Adjustment, $on,
            [$line, new PostingLine(null, $category->id, -$line->mxnCents())],
            $clientUuid ?? (string) Str::uuid(), note: $reason,
        );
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
                new PostingLine(null, $category->id, -$difference),
            ],
            $clientUuid ?? (string) Str::uuid(),
        );
    }

    /** What an amount of this account is worth in MXN on a date. */
    public function valueInMxn(Account $account, int $cents, string $on): int
    {
        return $this->accountLine($account, $cents, $on)->mxnCents();
    }

    private function accountLine(Account $account, int $cents, string $on): PostingLine
    {
        if ($account->currency === Money::BASE_CURRENCY) {
            return new PostingLine($account->id, null, $cents);
        }

        $quote = $this->_fx->quote($account->currency, $on, $this->_directory->ownerOf($account->ledger_id))
            ?? throw new InvalidTransaction('There is no exchange rate for that currency on that date.');

        return new PostingLine($account->id, null, $cents, $account->currency, $quote->rate, $quote->on, $quote->source, Money::convert($cents, $quote->rate));
    }

    /**
     * Category lines in MXN for amounts given in the account currency, converted at the same rate as the
     * account lines; the last line takes the rounding residue so the transaction adds up to exactly zero.
     *
     * @param  list<PostingLine>  $accountLines
     * @param  list<array{0: Category, 1: int}>  $parts
     * @return list<PostingLine>
     */
    private function categoryLines(array $accountLines, array $parts): array
    {
        $target = -array_sum(array_map(fn (PostingLine $line) => $line->mxnCents(), $accountLines));
        $rate = $accountLines[0]->fxRate;
        $lines = [];
        $assigned = 0;
        $last = count($parts) - 1;
        foreach ($parts as $i => [$category, $cents]) {
            $mxn = $i === $last ? $target - $assigned : Money::convert($cents, $rate);
            $lines[] = new PostingLine(null, $category->id, $mxn);
            $assigned += $mxn;
        }

        return $lines;
    }

    /**
     * Takes money set aside in an MXN envelope fed by hand, at most what it holds.
     */
    private function envelopeDraw(Envelope $envelope, int $mxnCents, string $on): EnvelopeLine
    {
        if (! $envelope->type->isManual() || $envelope->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Only MXN envelopes fed by hand can be spent from.');
        }
        $balance = (int) EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->where('envelope_id', $envelope->id)->sum('amount_cents');
        $draw = min($mxnCents, max($balance, 0));
        if ($draw <= 0) {
            throw new InvalidTransaction('That envelope has nothing set aside.');
        }

        return new EnvelopeLine($envelope->id, -$draw, $on, 'spend');
    }

    /**
     * A commitment paid by this transaction: it must belong to the debt being paid (or to no debt
     * for a plain expense), and only card payments settle card statements.
     */
    private function agendaPayment(ScheduledPayment $payment, ?int $debtId, bool $statement = false): ScheduledPayment
    {
        if ($payment->debt_id !== $debtId || ($payment->card_statement_id !== null) !== $statement || $payment->superseded_by_statement_id !== null) {
            throw new InvalidTransaction('That commitment does not belong to what is being paid.');
        }

        return $payment;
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

    /**
     * @return array{0: string, 1: string, 2: string} group id, business side uuid, personal side uuid
     */
    private function groupUuids(?string $clientUuid): array
    {
        if ($clientUuid === null) {
            return [(string) Str::uuid(), (string) Str::uuid(), (string) Str::uuid()];
        }

        $base = Uuid::fromString($clientUuid);

        return [
            Uuid::uuid5($base, 'group')->toString(),
            Uuid::uuid5($base, 'business')->toString(),
            Uuid::uuid5($base, 'personal')->toString(),
        ];
    }

    private function assertPositive(int $cents): void
    {
        if ($cents <= 0) {
            throw new InvalidTransaction('Amounts are positive; the direction comes from the operation.');
        }
    }

    private function assertAsset(Account $account): void
    {
        if ($account->type->nature() !== AccountNature::Asset) {
            throw new InvalidTransaction('This operation needs an asset account (cash, debit, savings).');
        }
    }

    private function assertBusinessCash(Account $cash): Ledger
    {
        $this->assertAsset($cash);
        $ledger = $this->_directory->ledger($cash->ledger_id);
        if ($ledger->type !== LedgerType::Business || $cash->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Sales, expenses with VAT and taxes use an MXN account of the business ledger.');
        }

        return $ledger;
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
