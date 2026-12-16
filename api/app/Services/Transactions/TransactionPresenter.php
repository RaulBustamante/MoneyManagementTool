<?php

namespace App\Services\Transactions;

use App\Enums\AccountNature;
use App\Enums\CategoryKind;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Posting;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Reads a transaction's postings back as one line a person recognizes: what it was, where the money
 * moved and how much. Expects postings with their account and category loaded.
 */
final class TransactionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Transaction $transaction): array
    {
        $postings = $transaction->postings;
        $money = $postings->filter(fn (Posting $p) => $this->isOwnAccount($p) && $p->account->type->nature() === AccountNature::Asset);
        $liability = $postings->first(fn (Posting $p) => $this->isOwnAccount($p) && $p->account->type->isLiability());
        $categories = $postings->filter(fn (Posting $p) => $p->category !== null);
        // A pay with payroll deductions also carries interest: what names it is the income.
        $category = $categories->first(fn (Posting $p) => $p->category->system_key === null)
            ?? $categories->first(fn (Posting $p) => $p->category->kind === CategoryKind::Income)
            ?? $categories->first();
        $main = $money->first() ?? $liability;
        [$title, $amount, $direction] = $this->headline($transaction, $money, $liability, $category, $main);

        return [
            'id' => $transaction->id,
            'occurred_on' => $transaction->occurred_on->toDateString(),
            'type' => $transaction->type->value,
            'title' => $title,
            'amount_cents' => $amount,
            'direction' => $direction,
            'account' => $main === null ? null : ['id' => $main->account->id, 'name' => $main->account->name],
            'category' => $category === null ? null : ['id' => $category->category->id, 'name' => $category->category->name],
            'parts' => $categories->count() < 2 && $transaction->type !== TransactionType::DebtPayment ? [] : $categories
                ->map(fn (Posting $p): array => ['name' => $p->category->name, 'cents' => abs($p->amount_mxn_cents)])->values()->all(),
            'original' => $main === null || $main->currency === 'MXN' ? null : [
                'cents' => abs($main->amount_cents), 'currency' => $main->currency, 'rate' => $main->fx_rate,
                'rate_on' => $main->fx_date?->toDateString(), 'source' => $main->fx_source,
            ],
            'planned' => $transaction->type === TransactionType::Expense ? $transaction->planned : null,
            'note' => $transaction->note,
            'installment_months' => $transaction->installment_months,
            'voided' => $transaction->isVoided(),
            'void_reason' => $transaction->void_reason,
            'editable' => $this->isEditable($transaction, $postings),
            'voidable' => ! $transaction->isVoided() && $transaction->type->isVoidable(),
        ];
    }

    /**
     * @param  Collection<int, Posting>  $money
     * @return array{0: string, 1: int, 2: string} title, MXN cents and direction (in, out, neutral)
     */
    private function headline(Transaction $transaction, Collection $money, ?Posting $liability, ?Posting $category, ?Posting $main): array
    {
        $movement = (int) $money->sum('amount_mxn_cents');
        $signed = $movement < 0 ? 'out' : 'in';
        $mainCents = abs((int) $main?->amount_mxn_cents);

        return match ($transaction->type) {
            TransactionType::Expense => [$category?->category->name ?? 'Pago de impuestos', $movement !== 0 ? abs($movement) : $this->chargedCents($transaction), 'out'],
            TransactionType::Income => [$category?->category->system_key === SystemCategory::Salary ? 'Cobro de nómina' : ($category?->category->name ?? 'Ingreso'), $movement, 'in'],
            TransactionType::Transfer => [$this->transferTitle($money), (int) $money->max('amount_mxn_cents'), 'neutral'],
            TransactionType::DebtPayment => ['Abono a '.($liability?->account->name ?? 'deuda'), abs($movement), 'neutral'],
            TransactionType::LoanDisbursement => ['Préstamo recibido: '.$liability?->account->name, abs($movement), 'neutral'],
            TransactionType::CardCharges => ['Cargos de '.$liability?->account->name, $mainCents, 'out'],
            TransactionType::OwnerDraw => ['Retiro de mi negocio', abs($movement), $signed],
            TransactionType::CapitalContribution => ['Aportación a mi negocio', abs($movement), $signed],
            TransactionType::OpeningBalance => ['Saldo inicial: '.$main?->account->name, $mainCents, 'neutral'],
            TransactionType::Adjustment => ['Ajuste de '.$main?->account->name, $mainCents, (int) $main?->amount_mxn_cents < 0 ? 'out' : 'in'],
            TransactionType::FxRevaluation => ['Cambio del dólar', $mainCents, (int) $main?->amount_mxn_cents < 0 ? 'out' : 'in'],
            TransactionType::Valuation => ['Nuevo valor de '.$main?->account->name, $mainCents, (int) $main?->amount_mxn_cents < 0 ? 'out' : 'in'],
        };
    }

    private function isOwnAccount(Posting $posting): bool
    {
        return $posting->account !== null && $posting->account->system_key === null;
    }

    /** Only a plain expense (one account, one category) is edited in place; the rest is voided and recorded again. */
    private function isEditable(Transaction $transaction, Collection $postings): bool
    {
        return $transaction->type === TransactionType::Expense
            && ! $transaction->isVoided()
            && $transaction->installment_months === null
            && $postings->count() === 2
            && $postings->contains(fn (Posting $p) => $p->category !== null && $p->category->system_key === null);
    }

    /** With a card no asset moves: what counts is what was charged to the category. */
    private function chargedCents(Transaction $transaction): int
    {
        return (int) $transaction->postings->filter(fn (Posting $p) => $p->category?->kind === CategoryKind::Expense)->sum('amount_mxn_cents');
    }

    /** @param Collection<int, Posting> $money */
    private function transferTitle(Collection $money): string
    {
        $from = $money->first(fn (Posting $p) => $p->amount_cents < 0);
        $to = $money->first(fn (Posting $p) => $p->amount_cents > 0);

        return "De {$from?->account->name} a {$to?->account->name}";
    }
}
