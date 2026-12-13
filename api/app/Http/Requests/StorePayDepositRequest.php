<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\ScheduledPayment;
use App\Services\Transactions\PayrollDeduction;

final class StorePayDepositRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'net_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'deductions' => ['sometimes', 'array', 'max:10'],
            'deductions.*.scheduled_payment_id' => ['required', 'distinct', $this->own('scheduled_payments')->whereNotNull('debt_id')->where('payroll_deducted', true)],
            'deductions.*.capital_cents' => ['required', ...$this->moneyOrZero()],
            'deductions.*.interest_cents' => ['required', ...$this->moneyOrZero()],
            'client_uuid' => $this->clientUuid(),
        ];
    }

    /** @return list<PayrollDeduction> */
    public function deductions(): array
    {
        $rows = array_values(array_filter(
            $this->validated('deductions') ?? [],
            fn (array $row): bool => (int) $row['capital_cents'] + (int) $row['interest_cents'] > 0,
        ));
        $payments = $this->ledger()->scheduledPayments()->with('debt')
            ->findMany(array_column($rows, 'scheduled_payment_id'))->keyBy('id');
        $loans = $this->ledger()->accounts()->findMany($payments->map(fn (ScheduledPayment $p) => $p->debt->account_id)->all())->keyBy('id');

        return array_map(function (array $row) use ($payments, $loans): PayrollDeduction {
            $payment = $payments[$row['scheduled_payment_id']];
            /** @var Account $loan */
            $loan = $loans[$payment->debt->account_id];

            return new PayrollDeduction($loan, (int) $row['capital_cents'], (int) $row['interest_cents'], $payment);
        }, $rows);
    }
}
