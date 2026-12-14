<?php

namespace App\Services\Cycles;

use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Support\Collection;

/**
 * Puts the names back on what a week keeps. Its snapshot only has ids and amounts, because names are
 * encrypted wherever they live (D-07); something archived or removed since then still has its name.
 */
final class WeekLabels
{
    /**
     * @param  list<array<string, mixed>>  $weeks  figures of a review or of a closed week
     * @return list<array<string, mixed>>
     */
    public function apply(int $ledgerId, array $weeks): array
    {
        $payments = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->where('ledger_id', $ledgerId)->whereIn('id', $this->ids($weeks, 'paid'))->get(['id', 'name', 'debt_id'])->keyBy('id');
        $debts = $this->debtNames($ledgerId, [...$this->ids($weeks, 'debt'), ...$payments->pluck('debt_id')->filter()->all()]);
        $categories = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->where('ledger_id', $ledgerId)->whereIn('id', $this->ids($weeks, 'caps'))->get(['id', 'name'])->pluck('name', 'id');

        return array_map(function (array $week) use ($payments, $debts, $categories): array {
            if (! isset($week['questions'])) {
                return [...$week, 'questions' => null]; // closed before the questions existed
            }
            $week['questions'] = [
                'paid' => $this->named($week['questions']['paid'], fn (int $id): ?string => $debts[$payments->get($id)?->debt_id ?? 0] ?? $payments->get($id)?->name),
                'caps' => $this->named($week['questions']['caps'], fn (int $id): ?string => $categories[$id] ?? null),
                'debt' => $this->named($week['questions']['debt'], fn (int $id): ?string => $debts[$id] ?? null),
            ];

            return $week;
        }, $weeks);
    }

    /**
     * @param  list<int>  $debtIds
     * @return Collection<int, string>
     */
    private function debtNames(int $ledgerId, array $debtIds): Collection
    {
        $accounts = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->where('ledger_id', $ledgerId)->whereIn('id', $debtIds)->pluck('account_id', 'id');
        $names = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->where('ledger_id', $ledgerId)->whereIn('id', $accounts->values())->get(['id', 'name'])->pluck('name', 'id');

        return $accounts->map(fn ($accountId): string => $names[$accountId]);
    }

    /**
     * @param  list<array<string, mixed>>  $weeks
     * @return list<int>
     */
    private function ids(array $weeks, string $question): array
    {
        return collect($weeks)->flatMap(fn (array $week): array => array_column($week['questions'][$question]['items'] ?? [], 'id'))
            ->unique()->values()->all();
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  callable(int): ?string  $nameOf
     * @return array<string, mixed>
     */
    private function named(array $answer, callable $nameOf): array
    {
        $answer['items'] = array_map(fn (array $item): array => [...$item, 'name' => $nameOf((int) $item['id'])], $answer['items']);

        return $answer;
    }
}
