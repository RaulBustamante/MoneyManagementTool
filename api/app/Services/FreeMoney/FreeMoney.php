<?php

namespace App\Services\FreeMoney;

use App\Services\Cycles\CycleWindow;

/**
 * The free amount until the next payday and how it came out ("Cómo salió").
 */
final readonly class FreeMoney
{
    /**
     * @param  list<array<string, scalar|null>>  $lines
     * @param  list<string>  $missingRates  currencies without a rate: the figure reads "Libre por actualizar" (D-08)
     */
    public function __construct(
        public int $freeCents,
        public int $livingCents,
        public int $duePaymentsCents,
        public int $cardReserveCents,
        public int $essentialPendingCents,
        public int $envelopesCents,
        public CycleWindow $cycle,
        public array $lines,
        public array $missingRates,
    ) {}

    public function isStale(): bool
    {
        return $this->missingRates !== [];
    }
}
