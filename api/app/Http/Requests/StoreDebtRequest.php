<?php

namespace App\Http\Requests;

use App\Enums\DebtType;
use App\Enums\Recurrence;
use App\Services\Debts\DebtRegistration;
use Illuminate\Validation\Rule;

final class StoreDebtRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(DebtType::class)],
            'name' => ['required', 'string', 'max:60'],
            'creditor' => ['nullable', 'string', 'max:60'],
            'currency' => ['sometimes', Rule::in(['MXN', 'USD'])],
            'balance_cents' => ['required', ...$this->moneyOrZero()],
            'original_cents' => ['nullable', ...$this->money()],
            'ordinary_rate' => ['nullable', 'decimal:0,4', 'min:0', 'max:999'],
            'cat' => ['nullable', 'decimal:0,4', 'min:0', 'max:9999'],
            'payroll_deducted' => ['sometimes', 'boolean'],
            // Money that just arrived (RN-04) instead of an existing balance.
            'received_into_account_id' => ['nullable', 'prohibited_if:type,credit_card', $this->ownAccount()],
            'installment_cents' => ['nullable', ...$this->money()],
            'next_due_on' => ['nullable', 'required_with:installment_cents', ...$this->dueDay()],
            'recurrence' => ['nullable', Rule::enum(Recurrence::class)],
            'installment_number' => ['nullable', 'integer', 'min:1', 'max:600'],
            'installment_total' => ['nullable', 'integer', 'min:1', 'max:600', Rule::when($this->filled('installment_number'), 'gte:installment_number')],
            'installment_plans' => ['sometimes', 'array', 'max:20'],
            'installment_plans.*.description' => ['nullable', 'string', 'max:60'],
            'installment_plans.*.total_cents' => ['required', ...$this->money()],
            'installment_plans.*.months' => ['required', 'integer', 'min:2', 'max:60'],
            'installment_plans.*.billed' => ['required', 'integer', 'min:0', 'lt:installment_plans.*.months'],
        ];
    }

    public function registration(): DebtRegistration
    {
        $data = $this->validated();

        return new DebtRegistration(
            type: DebtType::from($data['type']),
            name: $data['name'],
            balanceCents: (int) $data['balance_cents'],
            on: $this->today()->toDateString(),
            creditor: $data['creditor'] ?? null,
            currency: $data['currency'] ?? 'MXN',
            ordinaryRate: isset($data['ordinary_rate']) ? (string) $data['ordinary_rate'] : null,
            cat: isset($data['cat']) ? (string) $data['cat'] : null,
            originalCents: $data['original_cents'] ?? null,
            payrollDeducted: (bool) ($data['payroll_deducted'] ?? false),
            receivedIntoAccountId: $data['received_into_account_id'] ?? null,
            installmentCents: $data['installment_cents'] ?? null,
            nextDueOn: $data['next_due_on'] ?? null,
            recurrence: isset($data['recurrence']) ? Recurrence::from($data['recurrence']) : null,
            installmentNumber: $data['installment_number'] ?? null,
            installmentTotal: $data['installment_total'] ?? null,
            installmentPlans: array_map(fn (array $plan): array => [
                'description' => $plan['description'] ?? null,
                'total_cents' => (int) $plan['total_cents'],
                'months' => (int) $plan['months'],
                'billed' => (int) $plan['billed'],
            ], array_values($data['installment_plans'] ?? [])),
        );
    }
}
