<?php

namespace App\Services\Ledgers;

use App\Models\Account;
use App\Models\Transaction;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;

/**
 * Money between the owner and the business: two linked transactions, never income or expense of the
 * business (RN-08, RN-21, LIB-04).
 */
final class OwnerTransferService
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    /** @return list<Transaction> */
    public function draw(Account $businessCash, Account $personalAccount, int $cents, string $on, string $clientUuid): array
    {
        return $this->_transactions->recordGroup($this->_composer->ownerDraw($businessCash, $personalAccount, $cents, $on, $clientUuid));
    }

    /** @return list<Transaction> */
    public function contribute(Account $personalAccount, Account $businessCash, int $cents, string $on, string $clientUuid): array
    {
        return $this->_transactions->recordGroup($this->_composer->capitalContribution($personalAccount, $businessCash, $cents, $on, $clientUuid));
    }
}
