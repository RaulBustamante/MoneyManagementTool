<?php

use App\Models\FxRate;
use App\Services\Balances\AccountBalanceService;
use App\Services\Fx\FxService;
use App\Services\Fx\OfficialFxService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\Scenario;

/** @param  array<string, string>  $days  "dd-mm-yyyy" => rate, as the Diario Oficial answers */
function officialAnswers(array $days): void
{
    Http::fake(['sidof.segob.gob.mx/*' => Http::response([
        'messageCode' => 200,
        'response' => 'OK',
        'ListaIndicadores' => array_map(
            fn (string $rate, string $day): array => ['codIndicador' => 1, 'codTipoIndicador' => 158, 'fecha' => $day, 'valor' => $rate],
            $days, array_keys($days),
        ),
    ])]);
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-16 18:00:00', 'UTC'));
});

it('keeps the dollar FIX of each day and restates the dollar accounts with it (FX-01, RN-10)', function () {
    $s = Scenario::create();
    app(FxService::class)->setManualRate($s->user->id, 'USD', '18.20', '2026-12-10');
    $usd = $s->account('Cuenta en dólares', currency: 'USD');
    $s->opening($usd, 100000);
    officialAnswers(['14-12-2026' => 'N/E', '16-12-2026' => '19.8737', '15-12-2026' => '19.8735']);

    $newest = app(OfficialFxService::class)->refresh(CarbonImmutable::parse('2026-12-16', 'America/Mexico_City'));

    $quote = app(FxService::class)->quote('USD', '2026-12-16', $s->user->id);
    expect($newest)->toBe('2026-12-16')
        ->and(FxRate::query()->where('source', 'dof')->whereNull('user_id')->count())->toBe(2)
        ->and($quote?->rate)->toBe('19.873700')
        ->and($quote?->source)->toBe('dof')
        ->and(app(AccountBalanceService::class)->of($usd))->toMatchArray(['cents' => 100000, 'mxn' => 1987370]);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/158/09-12-2026/16-12-2026'));
});

it('lets the rate the person typed that day win over the official one (FX-01)', function () {
    $s = Scenario::create();
    app(FxService::class)->setManualRate($s->user->id, 'USD', '18.50', '2026-12-16');
    officialAnswers(['16-12-2026' => '19.8737']);

    app(OfficialFxService::class)->refresh(CarbonImmutable::parse('2026-12-16', 'America/Mexico_City'));

    $quote = app(FxService::class)->quote('USD', '2026-12-16', $s->user->id);
    expect($quote?->rate)->toBe('18.500000')->and($quote?->source)->toBe('manual');
});

it('keeps the last rate when the official source does not answer (FX-01, D-17)', function () {
    Sleep::fake();
    Http::fake(['sidof.segob.gob.mx/*' => Http::response('', 500)]);

    expect(app(OfficialFxService::class)->refresh(CarbonImmutable::parse('2026-12-16', 'America/Mexico_City')))->toBeNull()
        ->and(FxRate::query()->count())->toBe(0);
    $this->artisan('solvencia:official-fx')->assertSuccessful();
});

it('fetches the official rate from the command the scheduler runs (FX-01)', function () {
    officialAnswers(['16-12-2026' => '19.8737']);

    $this->artisan('solvencia:official-fx')->expectsOutputToContain('2026-12-16')->assertSuccessful();
    expect(FxRate::query()->where('source', 'dof')->value('rate'))->toBe('19.873700');
});
