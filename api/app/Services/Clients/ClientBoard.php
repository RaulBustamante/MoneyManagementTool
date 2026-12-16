<?php

namespace App\Services\Clients;

use App\Models\Client;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Statements\IncomeStatement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The business's clients and its monthly recurring revenue: what comes in every month without selling
 * again (NEG-04).
 */
final class ClientBoard
{
    private const HISTORY_MONTHS = 6;

    public function __construct(
        private readonly IncomeStatement $_income,
    ) {}

    /** @return array<string, mixed> */
    public function build(Ledger $ledger, CarbonImmutable $today): array
    {
        $clients = Client::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->orderBy('started_on')->orderBy('id')->get();
        $day = $today->toDateString();
        $monthStart = $today->startOfMonth()->toDateString();
        $active = $clients->filter(fn (Client $client): bool => $client->isActiveOn($day));

        $history = [];
        for ($back = self::HISTORY_MONTHS - 1; $back >= 0; $back--) {
            $end = $back === 0 ? $today : $today->startOfMonth()->subMonthsNoOverflow($back)->endOfMonth();
            $history[] = ['month' => $end->format('Y-m'), 'mrr_cents' => $this->mrr($clients, $end->toDateString())];
        }

        return [
            'clients' => $clients->sortByDesc(fn (Client $client): bool => $client->isActiveOn($day))->values()
                ->map(fn (Client $client): array => [
                    'id' => $client->id,
                    'name' => (string) $client->name,
                    'monthly_cents' => $client->monthly_cents,
                    'started_on' => $client->started_on->toDateString(),
                    'ended_on' => $client->ended_on?->toDateString(),
                    'active' => $client->isActiveOn($day),
                ])->all(),
            'mrr_cents' => $this->mrr($clients, $day),
            'active' => $active->count(),
            'new_cents' => (int) $clients->filter(fn (Client $client): bool => $client->started_on->toDateString() >= $monthStart && $client->isActiveOn($day))->sum('monthly_cents'),
            'lost_cents' => (int) $clients->filter(fn (Client $client): bool => $client->ended_on !== null && $client->ended_on->toDateString() >= $monthStart && $client->ended_on->toDateString() <= $day)->sum('monthly_cents'),
            'billed_cents' => $this->_income->totals($ledger->id, $monthStart, $day)['income_cents'],
            'history' => $history,
        ];
    }

    /** @param  Collection<int, Client>  $clients */
    private function mrr(Collection $clients, string $day): int
    {
        return (int) $clients->filter(fn (Client $client): bool => $client->isActiveOn($day))->sum('monthly_cents');
    }
}
