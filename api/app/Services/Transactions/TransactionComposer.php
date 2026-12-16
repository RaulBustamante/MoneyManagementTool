<?php

namespace App\Services\Transactions;

use App\Enums\AccountNature;
use App\Enums\AccountType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use App\Services\Fx\FxQuote;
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
        private readonly PostingFactory $_lines,
        private readonly AccountBalanceService $_balances,
    ) {}

    /**
     * A purchase with debit, cash or a card. With a card the expense and the liability count today
     * and the amount goes to the card's payment envelope (RN-05). It can pay a commitment of the
     * agenda and take money set aside in an envelope, so nothing counts twice (RN-01).
     */
    public function expense(Account $from, Category $category, int $cents, string $on, ?bool $planned = null, ?string $note = null, ?string $clientUuid = null, ?ScheduledPayment $payment = null, ?Envelope $fromEnvelope = null): TransactionDraft
    {
        TransactionRules::positive($cents);
        $account = $this->_lines->account($from, -$cents, $on);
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
            paymentLines: $payment === null ? [] : [new PaymentLine(TransactionRules::commitment($payment, null)->id, $cents)],
            planned: $planned, note: $note,
        );
    }

    /**
     * "Meses sin intereses" (RN-05): full expense and liability today; the envelope only receives
     * each installment when a statement includes it (CardStatementService::syncInstallments).
     */
    public function installmentPurchase(Account $card, Category $category, int $totalCents, int $months, string $on, ?string $description = null, ?bool $planned = null, ?string $clientUuid = null): TransactionDraft
    {
        TransactionRules::positive($totalCents);
        if ($card->type !== AccountType::CreditCard || $months < 2) {
            throw new InvalidTransaction('Installments need a credit card and at least two months.');
        }

        $account = $this->_lines->account($card, -$totalCents, $on);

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
        TransactionRules::positive($cents);
        TransactionRules::asset($to);
        $account = $this->_lines->account($to, $cents, $on);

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
        TransactionRules::positive($cents);
        if ($from->ledger_id !== $to->ledger_id || $from->currency !== $to->currency
            || $from->type->nature() !== AccountNature::Asset || $to->type->nature() !== AccountNature::Asset) {
            throw new InvalidTransaction('A transfer moves one currency between assets of one ledger; pay debts with cardPayment or loanPayment.');
        }

        return new TransactionDraft(
            $from->ledger_id, TransactionType::Transfer, $on,
            [$this->_lines->account($from, -$cents, $on), $this->_lines->account($to, $cents, $on)],
            $clientUuid ?? (string) Str::uuid(),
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
        TransactionRules::positive($netCents);
        TransactionRules::asset($to);
        if ($to->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Pay is recorded in MXN.');
        }
        $lines = [$this->_lines->account($to, $netCents, $on)];
        $payments = [];
        $gross = $netCents;
        $interest = null;
        foreach ($deductions as $deduction) {
            if ($deduction->loan->type !== AccountType::Loan || $deduction->loan->ledger_id !== $to->ledger_id || $deduction->loan->currency !== Money::BASE_CURRENCY) {
                throw new InvalidTransaction('A payroll deduction pays an MXN loan of the same ledger.');
            }
            if ($deduction->capitalCents > 0) {
                $lines[] = $this->_lines->account($deduction->loan, $deduction->capitalCents, $on);
            }
            if ($deduction->interestCents > 0) {
                $interest ??= $this->_directory->systemCategory($to->ledger_id, SystemCategory::Interest);
                $lines[] = new PostingLine(null, $interest->id, $deduction->interestCents);
            }
            $gross += $deduction->totalCents();
            if ($deduction->payment !== null) {
                $debt = $this->_directory->debtFor($deduction->loan);
                $payments[] = new PaymentLine(TransactionRules::commitment($deduction->payment, $debt->id)->id, $deduction->totalCents());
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
        $line = $this->_lines->account($account, $account->type->isLiability() ? -$naturalCents : $naturalCents, $on);
        $equity = $this->_directory->systemAccount($account->ledger_id, SystemAccount::OpeningEquity);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::OpeningBalance, $on,
            [$line, new PostingLine($equity->id, null, -$line->mxnCents())],
            $clientUuid ?? (string) Str::uuid(),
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
        $line = $this->_lines->account($account, $account->type->isLiability() ? -$naturalDifferenceCents : $naturalDifferenceCents, $on);
        $category = $this->_directory->systemCategory($account->ledger_id, SystemCategory::Adjustments);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::Adjustment, $on,
            [$line, new PostingLine(null, $category->id, -$line->mxnCents())],
            $clientUuid ?? (string) Str::uuid(), note: $reason,
        );
    }

    /**
     * Brings an investment, a retirement or a housing account to what it is worth today (INV-01, INV-02).
     * The difference goes to "Cambio de valor de inversiones", apart from what was put into it.
     */
    public function valuation(Account $account, int $valueCents, string $on, ?string $clientUuid = null): ?TransactionDraft
    {
        if (! $account->type->isLongTerm() || $account->system_key !== null || $account->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Only peso investment, retirement and housing accounts take a market value.');
        }
        $difference = $valueCents - $this->_balances->of($account)['mxn'];
        if ($difference === 0) {
            return null;
        }
        $category = $this->_directory->systemCategory($account->ledger_id, SystemCategory::MarketValue);

        return new TransactionDraft(
            $account->ledger_id, TransactionType::Valuation, $on,
            [$this->_lines->account($account, $difference, $on), new PostingLine(null, $category->id, -$difference)],
            $clientUuid ?? (string) Str::uuid(),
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
}
