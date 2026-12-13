<?php

namespace App\Services\Ledgers;

use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Benefit;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;

/**
 * An expected benefit only becomes income on the day it is received (RN-03, PRE-01). If that deposit
 * is voided, the benefit is expected again.
 */
final class BenefitService
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    public function receive(Ledger $ledger, Benefit $benefit, Account $to, int $cents, string $on, string $clientUuid): Transaction
    {
        $category = $this->_directory->systemCategory($ledger->id, SystemCategory::Benefits);

        return DB::transaction(function () use ($benefit, $to, $category, $cents, $on, $clientUuid): Transaction {
            $income = $this->_transactions->record($this->_composer->income($to, $category, $cents, $on, null, $clientUuid));
            if ($benefit->received_transaction_id !== $income->id) {
                $this->assertPending($benefit);
                $benefit->forceFill(['received_transaction_id' => $income->id])->save();
            }

            return $income;
        });
    }

    private function assertPending(Benefit $benefit): void
    {
        $received = $benefit->received_transaction_id !== null && Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereKey($benefit->received_transaction_id)->whereNull('voided_at')->exists();
        if ($received) {
            throw new \DomainException('That benefit was already received.');
        }
    }
}
