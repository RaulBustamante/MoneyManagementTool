<?php

namespace App\Services\Transactions;

use App\Enums\ScheduledPaymentStatus;
use App\Models\PaymentLink;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;

/**
 * Recomputes paid_cents and status of commitments from their payment links (RN-19).
 * Voided transactions no longer pay anything, so their commitments go back to pending (RN-18).
 */
final class ScheduledPaymentSettler
{
    /**
     * @param  list<int|null>  $scheduledPaymentIds
     */
    public function refresh(array $scheduledPaymentIds): void
    {
        $ids = array_values(array_unique(array_filter($scheduledPaymentIds)));
        if ($ids === []) {
            return;
        }

        $paid = PaymentLink::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions', 'transactions.id', '=', 'payment_links.transaction_id')
            ->whereIn('payment_links.scheduled_payment_id', $ids)
            ->whereNull('transactions.voided_at')
            ->groupBy('payment_links.scheduled_payment_id')
            ->selectRaw('payment_links.scheduled_payment_id AS sp_id, SUM(payment_links.amount_cents) AS paid')
            ->pluck('paid', 'sp_id');

        ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('id', $ids)->get()
            ->each(function (ScheduledPayment $payment) use ($paid): void {
                $cents = (int) ($paid[$payment->id] ?? 0);
                $status = match (true) {
                    $cents >= $payment->amount_cents => ScheduledPaymentStatus::Paid,
                    $cents > 0 => ScheduledPaymentStatus::Partial,
                    default => ScheduledPaymentStatus::Pending,
                };
                $payment->forceFill(['paid_cents' => $cents, 'status' => $status])->saveQuietly();
            });
    }
}
