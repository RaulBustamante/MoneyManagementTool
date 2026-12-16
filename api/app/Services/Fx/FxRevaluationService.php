<?php

namespace App\Services\Fx;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\FxRate;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\User;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;

/**
 * A new manual rate restates every account in that currency; the difference goes to
 * "Diferencia cambiaria" (RN-10).
 */
final class FxRevaluationService
{
    public function __construct(
        private readonly FxService $_fx,
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    public function setRate(User $user, string $currency, string $rate, string $on): FxRate
    {
        return DB::transaction(function () use ($user, $currency, $rate, $on): FxRate {
            $saved = $this->_fx->setManualRate($user->id, $currency, $rate, $on);
            $this->revalue($user, $currency, $on);

            return $saved;
        });
    }

    /** Restates every account of the person in that currency with the rate in force on that day. */
    public function revalue(User $user, string $currency, string $on): void
    {
        DB::transaction(function () use ($user, $currency, $on): void {
            $quote = $this->_fx->quote($currency, $on, $user->id);
            if ($quote === null) {
                return;
            }
            $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->whereIn('ledger_id', Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->where('user_id', $user->id))
                ->where('currency', $currency)
                ->where('type', '!=', AccountType::Equity->value)
                ->get();

            $drafts = [];
            foreach ($accounts as $account) {
                $drafts[] = $this->_composer->fxRevaluation($account, $quote, $on);
            }
            $drafts = array_values(array_filter($drafts));
            if ($drafts !== []) {
                $this->_transactions->recordGroup($drafts);
            }
        });
    }
}
