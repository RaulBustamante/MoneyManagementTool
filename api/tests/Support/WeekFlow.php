<?php

namespace Tests\Support;

use App\Models\Ledger;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * A week as the app lives it: the pay arrives, the balances are confirmed and the week is closed.
 */
final class WeekFlow
{
    public readonly string $url;

    private readonly TestCase $_api;

    public function __construct(
        private readonly Scenario $_s,
    ) {
        $_s->confirmTwoFactor();
        $this->_api = signInWithSecondFactor($_s->user);
        $this->url = "/api/ledgers/{$_s->personal->id}";
    }

    public function overview(string $key): mixed
    {
        return $this->_api->getJson("{$this->url}/overview")->assertOk()->json("data.{$key}");
    }

    /** @return array<string, mixed> */
    public function overviewOf(Ledger $ledger): array
    {
        return $this->_api->getJson("/api/ledgers/{$ledger->id}/overview")->assertOk()->json('data');
    }

    /** @return array<string, mixed>|null */
    public function review(): ?array
    {
        return $this->_api->getJson("{$this->url}/cycle-closes/pending")->assertOk()->json('data');
    }

    /** @return list<array<string, mixed>> */
    public function history(): array
    {
        return $this->_api->getJson("{$this->url}/cycle-closes")->assertOk()->json('data');
    }

    /** @param array<string, mixed> $data */
    public function post(string $path, array $data = []): TestResponse
    {
        return $this->_api->postJson("{$this->url}/{$path}", ['client_uuid' => (string) Str::uuid(), ...$data]);
    }

    /** @param array<string, mixed> $data */
    public function put(string $path, array $data): TestResponse
    {
        return $this->_api->putJson("{$this->url}/{$path}", $data);
    }

    public function depositOn(string $day, int $netCents = 785000): int
    {
        test()->travelTo("{$day} 18:00:00");

        return $this->post('pay-deposits', ['net_cents' => $netCents])->assertCreated()->json('data.id');
    }

    /** @param array<string, mixed> $data */
    public function close(string $from, array $data = []): TestResponse
    {
        $this->post("accounts/{$this->_s->checking->id}/reconcile", ['balance_cents' => naturalCents($this->_s->checking)])->assertOk();

        return $this->post('cycle-closes', ['from' => $from, ...$data]);
    }

    public function spend(string $category, int $cents, string $on, bool $planned = true, ?string $note = null): Transaction
    {
        return $this->_s->record($this->_s->compose()->expense($this->_s->checking, $this->_s->named($category), $cents, $on, $planned, note: $note));
    }
}
