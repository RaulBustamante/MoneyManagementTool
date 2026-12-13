<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\Category;

final readonly class ExpenseData
{
    /**
     * @param  bool|null  $planned  null applies the default of RN-13
     */
    public function __construct(
        public Account $from,
        public Category $category,
        public int $cents,
        public string $on,
        public string $clientUuid,
        public ?bool $planned = null,
        public ?string $note = null,
        public ?int $installmentMonths = null,
    ) {}
}
