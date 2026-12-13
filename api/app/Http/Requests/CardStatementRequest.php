<?php

namespace App\Http\Requests;

use App\Models\CardStatement;
use App\Services\Cards\StatementData;
use Closure;
use Illuminate\Validation\Rule;

/**
 * A new card statement or the correction of one; the cut date of an existing statement does not change.
 */
final class CardStatementRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'cut_on' => [
                Rule::requiredIf($this->statement() === null), 'date_format:Y-m-d',
                'before_or_equal:'.$this->today()->toDateString(),
                'after_or_equal:'.$this->today()->subYear()->toDateString(),
                fn (string $attribute, mixed $value, Closure $fail) => $this->isRepeated((string) $value) && $fail('Ese corte ya está capturado. Corrígelo en lugar de repetirlo.'),
            ],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->cutOn(), 'before_or_equal:'.$this->today()->addYear()->toDateString()],
            'statement_balance_cents' => ['required', ...$this->moneyOrZero()],
            'no_interest_payment_cents' => ['required', ...$this->moneyOrZero()],
            'minimum_payment_cents' => ['nullable', ...$this->moneyOrZero()],
            'planned_payment_cents' => ['nullable', ...$this->moneyOrZero()],
            'interest_cents' => ['nullable', ...$this->moneyOrZero()],
            'interest_vat_cents' => ['nullable', ...$this->moneyOrZero()],
            'fees_cents' => ['nullable', ...$this->moneyOrZero()],
            'credit_limit_cents' => ['nullable', ...$this->money()],
        ];
    }

    public function statementData(): StatementData
    {
        $optional = fn (string $key): ?int => $this->input($key) === null ? null : $this->integer($key);

        return new StatementData(
            cutOn: $this->cutOn(),
            dueOn: $this->string('due_on')->toString(),
            statementBalanceCents: $this->integer('statement_balance_cents'),
            noInterestPaymentCents: $this->integer('no_interest_payment_cents'),
            minimumPaymentCents: $optional('minimum_payment_cents'),
            interestCents: $this->integer('interest_cents'),
            interestVatCents: $this->integer('interest_vat_cents'),
            feesCents: $this->integer('fees_cents'),
            creditLimitCents: $optional('credit_limit_cents'),
            plannedPaymentCents: $optional('planned_payment_cents'),
        );
    }

    private function isRepeated(string $cutOn): bool
    {
        return $this->statement() === null && CardStatement::query()
            ->where('debt_id', $this->route('debt')->id)->whereDate('cut_on', $cutOn)->exists();
    }

    private function statement(): ?CardStatement
    {
        return $this->route('statement');
    }

    private function cutOn(): string
    {
        return $this->statement()?->cut_on->toDateString() ?? $this->string('cut_on')->toString();
    }
}
