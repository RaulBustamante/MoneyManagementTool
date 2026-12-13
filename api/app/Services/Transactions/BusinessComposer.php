<?php

namespace App\Services\Transactions;

use App\Enums\LedgerType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Services\Ledgers\LedgerDirectory;
use App\Support\Money;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Drafts for the business ledger: sales with VAT, expenses, taxes and the money that crosses to
 * or from the personal ledger (NEG-01, NEG-02, RN-08, RN-21).
 */
final class BusinessComposer
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
    ) {}

    /**
     * Owner draw (RN-08, RN-21): two linked transactions, business profit untouched.
     * A client uuid makes retries safe: both sides derive their own uuid from it.
     *
     * @return list<TransactionDraft>
     */
    public function ownerDraw(Account $businessCash, Account $personalAccount, int $cents, string $on, ?string $clientUuid = null): array
    {
        TransactionRules::positive($cents);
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
        TransactionRules::positive($cents);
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
     * A business sale (NEG-01): collected VAT is a liability, not income. VAT withheld by the customer
     * lowers what is owed; income tax withheld is an asset to credit later. The income tax estimated on
     * the sale, minus what was already withheld, is set aside with it (NEG-02).
     */
    public function businessSale(Account $cash, Category $income, int $subtotalCents, int $vatCents, string $on, ?string $clientUuid = null, int $vatWithheldCents = 0, int $incomeTaxWithheldCents = 0, ?string $note = null): TransactionDraft
    {
        TransactionRules::positive($subtotalCents);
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
        TransactionRules::positive($subtotalCents);
        $this->assertBusinessCash($cash);
        $total = $subtotalCents + $vatCents;
        $lines = [new PostingLine($cash->id, null, -$total), new PostingLine(null, $category->id, $subtotalCents)];
        if ($vatCents > 0) {
            $lines[] = new PostingLine($this->_directory->systemAccount($cash->ledger_id, SystemAccount::VatPayable)->id, null, $vatCents);
        }

        return new TransactionDraft(
            $cash->ledger_id, TransactionType::Expense, $on, $lines, $clientUuid ?? (string) Str::uuid(),
            paymentLines: $payment === null ? [] : [new PaymentLine(TransactionRules::commitment($payment, null)->id, $total)],
            planned: true, note: $note,
        );
    }

    /**
     * Paying taxes: VAT settles the liability and income tax is an expense that uses its envelope.
     */
    public function taxPayment(Account $cash, int $vatCents, int $incomeTaxCents, string $on, ?string $clientUuid = null): TransactionDraft
    {
        TransactionRules::positive($vatCents + $incomeTaxCents);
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

    private function assertBusinessCash(Account $cash): Ledger
    {
        TransactionRules::asset($cash);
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
