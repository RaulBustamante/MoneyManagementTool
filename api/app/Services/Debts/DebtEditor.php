<?php

namespace App\Services\Debts;

use App\Models\Account;
use App\Models\Debt;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use Illuminate\Support\Facades\DB;

/**
 * Changes what is known about a debt; its balance only moves with payments or a reconciliation (CTA-04).
 */
final class DebtEditor
{
    public function __construct(
        private readonly AccountBalanceService $_balances,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function update(Debt $debt, array $changes): Debt
    {
        return DB::transaction(function () use ($debt, $changes): Debt {
            $account = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($debt->account_id);
            if (isset($changes['name'])) {
                $account->name = $changes['name'];
            }
            if (array_key_exists('archived', $changes)) {
                $this->assertSettled($account, $changes['archived']);
                $account->archived_at = $changes['archived'] ? now() : null;
                if ($changes['archived']) {
                    $this->cancelOpenCommitments($debt);
                }
            }
            $account->save();

            $debt->fill(array_intersect_key($changes, array_flip(['creditor', 'ordinary_rate', 'cat', 'original_cents'])));
            $debt->balance_is_estimate = ! $debt->isCreditCard() && $debt->ordinary_rate === null;
            $debt->save();

            return $debt;
        });
    }

    private function assertSettled(Account $account, bool $archiving): void
    {
        if ($archiving && $this->_balances->naturalCents($account) !== 0) {
            throw new \DomainException('Only what is at zero can be closed.');
        }
    }

    private function cancelOpenCommitments(Debt $debt): void
    {
        ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debt->id)->where('paid_cents', 0)->where('status', 'pending')
            ->get()->each->delete();
        // A finished series never grows again (extendAll only follows open ones).
        ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->where('debt_id', $debt->id)->whereNotNull('series_uuid')
            ->update(['sequence_total' => 0]);
    }
}
