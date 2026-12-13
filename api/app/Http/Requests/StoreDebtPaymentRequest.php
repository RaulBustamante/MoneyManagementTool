<?php

namespace App\Http\Requests;

use App\Models\Envelope;
use App\Models\ScheduledPayment;
use App\Services\Debts\LoanParts;

final class StoreDebtPaymentRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'scheduled_payment_id' => ['nullable', $this->own('scheduled_payments')],
            'envelope_id' => ['nullable', $this->own('envelopes')],
            'interest_cents' => ['nullable', ...$this->moneyOrZero()],
            'vat_cents' => ['nullable', ...$this->moneyOrZero()],
            'insurance_cents' => ['nullable', ...$this->moneyOrZero()],
            'client_uuid' => $this->clientUuid(),
        ];
    }

    public function payment(): ?ScheduledPayment
    {
        return $this->input('scheduled_payment_id') === null
            ? null
            : $this->ledger()->scheduledPayments()->findOrFail($this->integer('scheduled_payment_id'));
    }

    public function envelope(): ?Envelope
    {
        return $this->input('envelope_id') === null ? null : $this->ledger()->envelopes()->findOrFail($this->integer('envelope_id'));
    }

    /** What the receipt says, or null to estimate it. */
    public function parts(): ?LoanParts
    {
        return $this->anyFilled(['interest_cents', 'vat_cents', 'insurance_cents'])
            ? new LoanParts($this->integer('interest_cents'), $this->integer('vat_cents'), $this->integer('insurance_cents'))
            : null;
    }
}
