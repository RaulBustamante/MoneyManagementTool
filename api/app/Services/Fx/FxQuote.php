<?php

namespace App\Services\Fx;

final readonly class FxQuote
{
    public function __construct(
        public string $currency,
        public string $rate,
        public string $on,
        public string $source,
    ) {}
}
