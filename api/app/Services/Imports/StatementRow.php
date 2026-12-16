<?php

namespace App\Services\Imports;

use App\Models\Category;

/** One line of a bank statement: money in is positive, money out (or a card charge) negative. */
final readonly class StatementRow
{
    public function __construct(
        public string $on,
        public string $description,
        public int $cents,
        public bool $include = false,
        public ?Category $category = null,
        public ?string $clientUuid = null,
    ) {}
}
