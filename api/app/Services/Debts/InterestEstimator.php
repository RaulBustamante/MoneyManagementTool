<?php

namespace App\Services\Debts;

use App\Support\Money;
use RoundingMode;

final class InterestEstimator
{
    private const VAT_BASIS_POINTS = 1600;

    /**
     * COM-07: average daily balance × ordinary annual rate ÷ 360 × days of the period, plus 16 % VAT.
     */
    public function estimate(int $averageCents, string $annualRatePercent, int $days): InterestEstimate
    {
        $raw = bcdiv(bcmul(bcmul((string) max($averageCents, 0), $annualRatePercent, 6), (string) $days, 6), '36000', 10);
        $interest = (int) bcround($raw, 0, RoundingMode::HalfEven);

        return new InterestEstimate($interest, Money::basisPoints($interest, self::VAT_BASIS_POINTS));
    }

    /**
     * How much of an installment is interest and VAT; the rest lowers the debt. An installment that does
     * not even cover its interest lowers nothing.
     */
    public function withinInstallment(int $balanceCents, string $annualRatePercent, int $days, int $installmentCents): InterestEstimate
    {
        $estimate = $this->estimate($balanceCents, $annualRatePercent, $days);
        if ($estimate->totalCents() <= $installmentCents) {
            return $estimate;
        }

        $vat = Money::basisPoints($installmentCents, intdiv(self::VAT_BASIS_POINTS * 10000, 10000 + self::VAT_BASIS_POINTS));

        return new InterestEstimate($installmentCents - $vat, $vat);
    }
}
