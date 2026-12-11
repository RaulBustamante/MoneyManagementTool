<?php

use App\Services\Cards\CardEnvelopeBook;
use App\Support\Money;

it('converts with banker\'s rounding (NFR-01)', function () {
    expect(Money::convert(2000, '18.20'))->toBe(36400)
        ->and(Money::convert(1, '0.5'))->toBe(0)
        ->and(Money::convert(3, '0.5'))->toBe(2)
        ->and(Money::convert(-3, '0.5'))->toBe(-2);
});

it('splits by basis points with the residue on the last line (TC-023 figures)', function () {
    expect(Money::splitByBasisPoints(425015, [4000, 2000, 2000, 1000, 1000]))
        ->toBe([170006, 85003, 85003, 42502, 42501]);
});

it('refuses basis points that do not add up to 10,000', function () {
    expect(fn () => Money::splitByBasisPoints(1000, [5000, 4000]))->toThrow(InvalidArgumentException::class);
});

it('divides into equal installments', function () {
    expect(Money::divide(780000, 12))->toBe(65000)
        ->and(Money::divide(100000, 3))->toBe(33333);
});

it('splits card envelope lots at the last cut', function () {
    $lots = [['on' => '2026-12-01', 'cents' => 30000], ['on' => '2026-12-14', 'cents' => 50000]];

    expect(CardEnvelopeBook::split($lots, '2026-12-02'))->toBe(['pre' => 30000, 'post' => 50000])
        ->and(CardEnvelopeBook::split($lots, null))->toBe(['pre' => 0, 'post' => 80000]);
});
