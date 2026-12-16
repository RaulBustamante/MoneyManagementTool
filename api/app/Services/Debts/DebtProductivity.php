<?php

namespace App\Services\Debts;

use App\Models\Debt;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;

/**
 * The four conditions of a positive debt, with no exceptions (METODO.md, level 8; INV-04). A debt is
 * marked productive only while it passes all four; reviewing it again with worse numbers takes the
 * mark away.
 */
final class DebtProductivity
{
    /** The asset's income has to cover the payment this many times. */
    private const COVERAGE_PERCENT = 125;

    /** The worst case: this many months without the asset's income, paid without the reserve. */
    public const WORST_CASE_MONTHS = 6;

    public function __construct(
        private readonly AuditLogger $_audit,
    ) {}

    /**
     * @param  array{income_cents: int, payment_cents: int, return_percent: float|int|string, cost_percent: float|int|string, buffer_cents: int}  $numbers
     * @return array{income: bool, return: bool, coverage: bool, worst_case: bool}
     */
    public function conditions(array $numbers): array
    {
        return [
            'income' => $numbers['income_cents'] > 0,
            'return' => (float) $numbers['return_percent'] > (float) $numbers['cost_percent'],
            'coverage' => $numbers['income_cents'] * 100 >= $numbers['payment_cents'] * self::COVERAGE_PERCENT,
            'worst_case' => $numbers['buffer_cents'] >= $numbers['payment_cents'] * self::WORST_CASE_MONTHS,
        ];
    }

    /**
     * @param  array{income_cents: int, payment_cents: int, return_percent: float|int|string, cost_percent: float|int|string, buffer_cents: int}  $numbers
     * @return array{conditions: array{income: bool, return: bool, coverage: bool, worst_case: bool}, productive: bool}
     */
    public function review(Debt $debt, array $numbers, CarbonImmutable $today): array
    {
        $conditions = $this->conditions($numbers);
        $productive = ! in_array(false, $conditions, true);
        $debt->forceFill(['productive' => $productive, 'productive_checked_on' => $today->toDateString()])->save();
        $this->_audit->record($debt, 'productivity_reviewed', ['productive' => $productive]);

        return ['conditions' => $conditions, 'productive' => $productive];
    }
}
