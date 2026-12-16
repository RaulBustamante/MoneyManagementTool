<?php

namespace App\Http\Requests;

/** INV-04: the numbers of the asset a debt bought, to check the four conditions of a positive debt. */
final class ReviewDebtRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'income_cents' => ['required', ...$this->moneyOrZero()],
            'payment_cents' => ['required', ...$this->money()],
            'return_percent' => ['required', 'numeric', 'min:-100', 'max:1000'],
            'cost_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'buffer_cents' => ['required', ...$this->moneyOrZero()],
        ];
    }

    /** @return array{income_cents: int, payment_cents: int, return_percent: float, cost_percent: float, buffer_cents: int} */
    public function numbers(): array
    {
        return [
            'income_cents' => $this->integer('income_cents'),
            'payment_cents' => $this->integer('payment_cents'),
            'return_percent' => $this->float('return_percent'),
            'cost_percent' => $this->float('cost_percent'),
            'buffer_cents' => $this->integer('buffer_cents'),
        ];
    }
}
