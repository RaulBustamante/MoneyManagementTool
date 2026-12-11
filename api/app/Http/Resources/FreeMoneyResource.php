<?php

namespace App\Http\Resources;

use App\Services\FreeMoney\FreeMoney;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FreeMoney */
final class FreeMoneyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'free_cents' => $this->freeCents,
            'stale' => $this->isStale(),
            'missing_rates' => $this->missingRates,
            'breakdown' => [
                'living_cents' => $this->livingCents,
                'due_payments_cents' => $this->duePaymentsCents,
                'card_reserve_cents' => $this->cardReserveCents,
                'essential_pending_cents' => $this->essentialPendingCents,
                'envelopes_cents' => $this->envelopesCents,
                'lines' => $this->lines,
            ],
            'cycle' => [
                'started_on' => $this->cycle->startedOn,
                'next_payday' => $this->cycle->nextPayday,
                'is_payday_today' => $this->cycle->isPaydayToday,
                'is_pay_overdue' => $this->cycle->isPayOverdue,
                'name' => $this->cycle->name(),
            ],
        ];
    }
}
