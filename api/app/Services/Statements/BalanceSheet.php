<?php

namespace App\Services\Statements;

use App\Enums\AccountType;
use App\Enums\LedgerType;
use App\Enums\SystemAccount;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;

/**
 * What a ledger has, what it owes and what it is worth on a day (EST-01). The personal one also adds
 * the business at what it is worth, instead of what was put into it, so nothing counts twice (LIB-05).
 */
final class BalanceSheet
{
    private const ASSETS = [
        'cash' => [AccountType::Debit, AccountType::Cash],
        'savings' => [AccountType::Savings],
        'investments' => [AccountType::Investment],
        'retirement' => [AccountType::Retirement],
        'housing' => [AccountType::Housing],
        'vouchers' => [AccountType::Voucher],
        'receivable' => [AccountType::Receivable],
    ];

    private const LIABILITIES = [
        'cards' => [AccountType::CreditCard],
        'loans' => [AccountType::Loan],
        'payable' => [AccountType::Payable],
    ];

    /**
     * @return array{on: string, assets: list<array{group: string, cents: int}>, liabilities: list<array{group: string, cents: int}>, assets_cents: int, liabilities_cents: int, net_worth_cents: int, business_cents: int|null, total_cents: int}
     */
    public function on(Ledger $ledger, string $day): array
    {
        $own = $this->of($ledger->id, $day);
        $sheet = [...$own, 'on' => $day, 'business_cents' => null, 'total_cents' => $own['net_worth_cents']];
        unset($sheet['in_business_cents']);
        $business = $ledger->isPersonal()
            ? Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('user_id', $ledger->user_id)->where('type', LedgerType::Business)->value('id')
            : null;
        if ($business !== null) {
            $worth = $this->of((int) $business, $day)['net_worth_cents'];
            $sheet['business_cents'] = $worth;
            // What was put into the business is the business itself: it counts once, at what it is worth.
            $sheet['total_cents'] = $own['net_worth_cents'] - $own['in_business_cents'] + $worth;
        }

        return $sheet;
    }

    /**
     * @return array{assets: list<array{group: string, cents: int}>, liabilities: list<array{group: string, cents: int}>, assets_cents: int, liabilities_cents: int, net_worth_cents: int, in_business_cents: int}
     */
    public function of(int $ledgerId, string $day): array
    {
        $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'postings.account_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNull('t.voided_at')
            ->where('t.occurred_on', '<=', $day.' 23:59:59')
            ->where('a.type', '!=', AccountType::Equity->value)
            ->groupBy('a.type', 'a.system_key')
            ->selectRaw('a.type, a.system_key, SUM(postings.amount_mxn_cents) AS mxn')
            ->get();

        $inBusiness = (int) $rows->where('system_key', SystemAccount::BusinessInvestment->value)->sum('mxn');
        $sum = fn (array $types): int => (int) $rows
            ->filter(fn ($row): bool => $row->system_key !== SystemAccount::BusinessInvestment->value && in_array($row->type, array_map(fn (AccountType $type): string => $type->value, $types), true))
            ->sum('mxn');
        $assets = $this->lines(array_map($sum, self::ASSETS) + ['business' => $inBusiness]);
        $liabilities = $this->lines(array_map(fn (array $types): int => -$sum($types), self::LIABILITIES));
        $has = array_sum(array_column($assets, 'cents'));
        $owes = array_sum(array_column($liabilities, 'cents'));

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'assets_cents' => $has,
            'liabilities_cents' => $owes,
            'net_worth_cents' => $has - $owes,
            'in_business_cents' => $inBusiness,
        ];
    }

    /**
     * @param  array<string, int>  $groups
     * @return list<array{group: string, cents: int}>
     */
    private function lines(array $groups): array
    {
        $lines = [];
        foreach ($groups as $group => $cents) {
            if ($cents !== 0) {
                $lines[] = ['group' => $group, 'cents' => $cents];
            }
        }

        return $lines;
    }
}
