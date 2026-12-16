<?php

namespace App\Services\Plan;

use App\Enums\AccountType;
use App\Enums\EnvelopeType;
use App\Enums\TransactionType;
use App\Models\EnvelopeEntry;
use App\Models\PaymentLink;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Share of what came in during the last four weeks that built something: money moved out of the
 * spending accounts and debt paid beyond its installments (NIV-03).
 */
final class SavingsRate
{
    private const WINDOW_DAYS = 28;

    /** Null when nothing came in. It can be negative: that month the reserve was used. */
    public function percent(int $ledgerId, CarbonImmutable $today): ?int
    {
        return $this->between($ledgerId, $today->subDays(self::WINDOW_DAYS - 1)->toDateString(), $today->toDateString());
    }

    /** The same share over any span of days, such as a month of the history (NIV-04). */
    public function between(int $ledgerId, string $from, string $to): ?int
    {
        $days = [$from, $to.' 23:59:59'];
        $income = $this->onAssets($ledgerId, $days)
            ->whereIn('t.type', [TransactionType::Income->value, TransactionType::OwnerDraw->value])
            ->where('postings.amount_mxn_cents', '>', 0)->sum('postings.amount_mxn_cents');
        if ((int) $income <= 0) {
            return null;
        }
        $moved = $this->onAssets($ledgerId, $days)->where('t.type', TransactionType::Transfer->value)
            ->where('a.for_living', false)->sum('postings.amount_mxn_cents');
        $built = (int) $moved + $this->extraOnLoans($ledgerId, $days) + $this->extraOnCards($ledgerId, $days);

        return (int) round($built * 100 / (int) $income);
    }

    /**
     * What was paid to loans beyond the commitments it covered.
     *
     * @param  array{0: string, 1: string}  $days
     */
    private function extraOnLoans(int $ledgerId, array $days): int
    {
        $payments = $this->paymentsTo(AccountType::Loan, $ledgerId, $days);
        if ($payments === []) {
            return 0;
        }
        $paid = -(int) $this->onAssets($ledgerId, $days)->whereIn('t.id', $payments)->sum('postings.amount_mxn_cents');
        $linked = (int) PaymentLink::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('transaction_id', $payments)->sum('amount_cents');

        return max($paid - $linked, 0);
    }

    /**
     * Paying this month's purchases is not saving, so on a card only what came out of an envelope counts.
     *
     * @param  array{0: string, 1: string}  $days
     */
    private function extraOnCards(int $ledgerId, array $days): int
    {
        $payments = $this->paymentsTo(AccountType::CreditCard, $ledgerId, $days);
        if ($payments === []) {
            return 0;
        }

        return -(int) EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('envelopes as e', 'e.id', '=', 'envelope_entries.envelope_id')
            ->whereIn('envelope_entries.transaction_id', $payments)
            ->where('e.type', '!=', EnvelopeType::CardPayment->value)
            ->sum('envelope_entries.amount_cents');
    }

    /**
     * @param  array{0: string, 1: string}  $days
     * @return list<int> transaction ids
     */
    private function paymentsTo(AccountType $type, int $ledgerId, array $days): array
    {
        return $this->postings($ledgerId, $days)
            ->where('t.type', TransactionType::DebtPayment->value)->where('a.type', $type->value)
            ->distinct()->pluck('t.id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * @param  array{0: string, 1: string}  $days
     * @return Builder<Posting>
     */
    private function onAssets(int $ledgerId, array $days): Builder
    {
        return $this->postings($ledgerId, $days)->whereIn('a.type', AccountType::assets());
    }

    /**
     * @param  array{0: string, 1: string}  $days
     * @return Builder<Posting>
     */
    private function postings(int $ledgerId, array $days): Builder
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'postings.account_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', $days);
    }
}
