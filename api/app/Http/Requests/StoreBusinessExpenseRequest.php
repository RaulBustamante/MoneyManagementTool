<?php

namespace App\Http\Requests;

use App\Models\ScheduledPayment;

final class StoreBusinessExpenseRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'category_id' => ['required', $this->ownCategory('expense')],
            'subtotal_cents' => ['required', ...$this->money()],
            'vat_cents' => ['required', ...$this->moneyOrZero()],
            'occurred_on' => $this->pastDay(),
            'note' => ['nullable', 'string', 'max:140'],
            'scheduled_payment_id' => ['nullable', $this->own('scheduled_payments')],
            'client_uuid' => $this->clientUuid(),
        ];
    }

    public function payment(): ?ScheduledPayment
    {
        return $this->input('scheduled_payment_id') === null
            ? null
            : $this->ledger()->scheduledPayments()->findOrFail($this->integer('scheduled_payment_id'));
    }
}
