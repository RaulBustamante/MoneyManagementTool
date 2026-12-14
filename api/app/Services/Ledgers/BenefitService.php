<?php

namespace App\Services\Ledgers;

use App\Enums\AllocationDestination;
use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Benefit;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Allocation\ExtraIncomeAllocator;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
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
        private readonly ExtraIncomeAllocator $_allocator,
    ) {}

    /**
     * @return array{income: Transaction, moved_cents: int} the income and what went on to its destination (ONB-03)
     */
    public function receive(Ledger $ledger, Benefit $benefit, Account $to, int $cents, string $on, string $clientUuid, AllocationDestination $destination, CarbonImmutable $today): array
    {
        $category = $this->_directory->systemCategory($ledger->id, SystemCategory::Benefits);

        return DB::transaction(function () use ($ledger, $benefit, $to, $category, $cents, $on, $clientUuid, $destination, $today): array {
            $income = $this->_transactions->record($this->_composer->income($to, $category, $cents, $on, null, $clientUuid));
            if ($benefit->received_transaction_id === $income->id) {
                return ['income' => $income, 'moved_cents' => 0]; // a retry: its destination was already given
            }
            $this->assertPending($benefit);
            $benefit->forceFill(['received_transaction_id' => $income->id])->save();

            return ['income' => $income, 'moved_cents' => $this->_allocator->allocate($ledger, $to, $cents, $destination, $today)];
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
