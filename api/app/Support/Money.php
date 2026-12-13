<?php

namespace App\Support;

use RoundingMode;

/**
 * Integer-cent arithmetic (NFR-01): money never touches floats.
 */
final class Money
{
    public const BASE_CURRENCY = 'MXN';

    /**
     * Converts cents of a foreign currency to MXN cents with banker's rounding.
     */
    public static function convert(int $cents, string $rate): int
    {
        return (int) bcround(bcmul((string) $cents, $rate, 10), 0, RoundingMode::HalfEven);
    }

    /**
     * One equal part of an amount, with banker's rounding (for example a monthly installment).
     */
    public static function divide(int $cents, int $parts): int
    {
        return (int) bcround(bcdiv((string) $cents, (string) $parts, 10), 0, RoundingMode::HalfEven);
    }

    /**
     * A share of an amount in basis points, with banker's rounding.
     */
    public static function basisPoints(int $cents, int $basisPoints): int
    {
        return (int) bcround(bcdiv(bcmul((string) $cents, (string) $basisPoints, 0), '10000', 10), 0, RoundingMode::HalfEven);
    }

    /**
     * Splits an amount by basis points (summing 10,000) with banker's rounding;
     * the residue goes to the last line so the parts always add up exactly.
     *
     * @param  list<int>  $basisPoints
     * @return list<int>
     */
    public static function splitByBasisPoints(int $cents, array $basisPoints): array
    {
        if (array_sum($basisPoints) !== 10000) {
            throw new \InvalidArgumentException('Basis points must add up to 10,000.');
        }

        $parts = [];
        $assigned = 0;
        $last = count($basisPoints) - 1;
        foreach ($basisPoints as $i => $bp) {
            $part = $i === $last
                ? $cents - $assigned
                : self::basisPoints($cents, $bp);
            $parts[] = $part;
            $assigned += $part;
        }

        return $parts;
    }
}
