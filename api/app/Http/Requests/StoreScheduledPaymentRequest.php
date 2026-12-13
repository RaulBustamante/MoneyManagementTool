<?php

namespace App\Http\Requests;

use App\Enums\Recurrence;
use App\Services\Agenda\ScheduleData;
use Illuminate\Validation\Rule;

/**
 * A commitment that is not a debt: rent, services, subscriptions, property tax (COM-08).
 */
final class StoreScheduledPaymentRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'amount_cents' => ['required', ...$this->money()],
            'due_on' => ['required', ...$this->dueDay()],
            'category_id' => ['nullable', $this->ownCategory('expense')],
            'essential' => ['sometimes', 'boolean'],
            'recurrence' => ['nullable', Rule::enum(Recurrence::class)],
        ];
    }

    public function schedule(): ScheduleData
    {
        return new ScheduleData(
            dueOn: $this->string('due_on')->toString(),
            amountCents: $this->integer('amount_cents'),
            name: $this->string('name')->toString(),
            categoryId: $this->input('category_id') === null ? null : $this->integer('category_id'),
            essential: $this->boolean('essential'),
            recurrence: $this->enum('recurrence', Recurrence::class),
        );
    }
}
