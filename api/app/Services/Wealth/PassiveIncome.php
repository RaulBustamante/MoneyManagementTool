<?php

namespace App\Services\Wealth;

use App\Enums\CategoryKind;
use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use Carbon\CarbonImmutable;

/**
 * Income that comes without working for it, by source, against the essential cost (INV-06): when it
 * covers all of it, that is the crossing point of level 8. It is the average of the last whole months,
 * counting only the months since the ledger has data.
 */
final class PassiveIncome
{
    public const MONTHS = 3;

    private const DAYS_PER_MONTH = 365 / 12;

    /**
     * @return array{monthly_cents: int, essential_monthly_cents: int, crossing_percent: int|null, months: int, sources: list<array{id: int, name: string, monthly_cents: int}>}
     */
    public function summary(int $ledgerId, int $essentialDailyCents, CarbonImmutable $today): array
    {
        $to = $today->startOfMonth()->subDay();
        $from = $today->startOfMonth()->subMonths(self::MONTHS);
        $first = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNull('voided_at')->min('occurred_on');
        if ($first !== null) {
            $from = $from->max(CarbonImmutable::parse((string) $first)->startOfMonth());
        }
        $months = $from->greaterThan($to) ? 0 : (int) $from->diffInMonths($to->addDay());

        $sources = [];
        if ($months > 0) {
            $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
                ->join('categories as c', 'c.id', '=', 'postings.category_id')
                ->where('postings.ledger_id', $ledgerId)
                ->where('c.kind', CategoryKind::Income->value)
                ->where('c.passive', true)
                ->whereNull('t.voided_at')
                ->whereBetween('t.occurred_on', [$from->toDateString(), $to->toDateString().' 23:59:59'])
                ->groupBy('postings.category_id')
                ->selectRaw('postings.category_id, SUM(postings.amount_mxn_cents) AS mxn')
                ->get();
            $names = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('id', $rows->pluck('category_id'))->pluck('name', 'id');
            foreach ($rows as $row) {
                $sources[] = ['id' => (int) $row->category_id, 'name' => (string) ($names[$row->category_id] ?? ''), 'monthly_cents' => intdiv(-(int) $row->mxn, $months)];
            }
            usort($sources, fn (array $a, array $b): int => $b['monthly_cents'] <=> $a['monthly_cents']);
        }

        $monthly = array_sum(array_column($sources, 'monthly_cents'));
        $essential = (int) round($essentialDailyCents * self::DAYS_PER_MONTH);

        return [
            'monthly_cents' => $monthly,
            'essential_monthly_cents' => $essential,
            'crossing_percent' => $essential > 0 ? intdiv($monthly * 100, $essential) : null,
            'months' => $months,
            'sources' => $sources,
        ];
    }
}
