<?php

namespace App\Services\Clients;

use App\Models\Client;
use App\Models\Ledger;

/** Adds a client and keeps its subscription up to date; a client that leaves keeps its history (NEG-04). */
final class ClientService
{
    /** @param  array{name: string, monthly_cents?: int|null, started_on: string}  $details */
    public function create(Ledger $ledger, array $details): Client
    {
        return Client::create([
            'ledger_id' => $ledger->id,
            'name' => $details['name'],
            'monthly_cents' => $details['monthly_cents'] ?? null,
            'started_on' => $details['started_on'],
        ]);
    }

    /** @param  array<string, mixed>  $changes  only what changes */
    public function update(Client $client, array $changes): Client
    {
        $client->fill(array_intersect_key($changes, array_flip(['name', 'monthly_cents', 'started_on', 'ended_on'])));
        if ($client->ended_on !== null && $client->ended_on->lt($client->started_on)) {
            throw new \DomainException('A client cannot leave before it started.');
        }
        $client->save();

        return $client;
    }
}
