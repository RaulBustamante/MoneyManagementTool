<?php

namespace App\Http\Requests;

use App\Models\Envelope;
use App\Models\ScheduledPayment;
use App\Models\WishItem;
use App\Services\Transactions\ExpenseData;

/**
 * A new expense or the corrected version of one.
 */
final class ExpenseRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'category_id' => ['required', $this->ownCategory('expense')],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'planned' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:140'],
            'client_uuid' => $this->clientUuid(),
            'installment_months' => ['nullable', 'integer', 'min:2', 'max:60', 'prohibits:scheduled_payment_id,envelope_id'],
            'scheduled_payment_id' => ['nullable', $this->own('scheduled_payments')],
            'envelope_id' => ['nullable', $this->own('envelopes')],
            'wish_item_id' => ['nullable', 'prohibits:scheduled_payment_id', $this->own('wish_items')],
        ];
    }

    public function expense(): ExpenseData
    {
        return new ExpenseData(
            $this->account(),
            $this->category(),
            $this->integer('amount_cents'),
            $this->day(),
            $this->string('client_uuid')->toString(),
            $this->input('planned') === null ? null : $this->boolean('planned'),
            $this->input('note'),
            $this->input('installment_months') === null ? null : $this->integer('installment_months'),
        );
    }

    public function payment(): ?ScheduledPayment
    {
        return $this->input('scheduled_payment_id') === null
            ? null
            : $this->ledger()->scheduledPayments()->findOrFail($this->integer('scheduled_payment_id'));
    }

    /** What the person was thinking about buying, when this expense is the answer (ALC-03). */
    public function wishItem(): ?WishItem
    {
        return $this->input('wish_item_id') === null ? null : $this->ledger()->wishItems()->findOrFail($this->integer('wish_item_id'));
    }

    public function envelope(): ?Envelope
    {
        return $this->input('envelope_id') === null ? null : $this->ledger()->envelopes()->findOrFail($this->integer('envelope_id'));
    }
}
