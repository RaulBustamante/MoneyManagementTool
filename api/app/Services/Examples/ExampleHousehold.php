<?php

namespace App\Services\Examples;

use App\Models\Account;
use App\Models\Category;
use App\Models\ScheduledPayment;

/** What the example person set up in their Foto de hoy, to spend from it day by day. */
final readonly class ExampleHousehold
{
    /**
     * @param  array<string, Category>  $categories  by name
     */
    public function __construct(
        public Account $bank,
        public Account $cash,
        public Account $businessCash,
        public array $categories,
        public ScheduledPayment $internet,
    ) {}

    public function category(string $name): Category
    {
        return $this->categories[$name] ?? throw new \LogicException("The example has no category {$name}.");
    }
}
