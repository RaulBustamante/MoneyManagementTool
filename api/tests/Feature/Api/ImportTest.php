<?php

use App\Enums\CategoryKind;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-16 18:00:00');
    $s = $this->s = Scenario::create();
    $s->confirmTwoFactor();
    $s->opening($s->checking, 400000, '2026-12-01');
    $this->byHand = $s->record($s->compose()->expense($s->checking, $s->named('Súper'), 85000, '2026-12-05', true));
    $this->coffee = $s->category('Café');
    $this->extra = $s->category('Ingresos extra', kind: CategoryKind::Income);

    $this->file = fn (array $include = []): array => array_map(fn (array $row, int $index): array => [
        ...$row, ...($include[$index] ?? []),
    ], [
        ['on' => '2026-12-01', 'description' => 'COMISION MANEJO DE CUENTA', 'cents' => -10000],
        ['on' => '2026-12-06', 'description' => 'WALMART SUPERCENTER 1234', 'cents' => -85000],
        ['on' => '2026-12-08', 'description' => 'OXXO 5678', 'cents' => -4500],
        ['on' => '2026-12-08', 'description' => 'OXXO 5678', 'cents' => -4500],
        ['on' => '2026-12-10', 'description' => 'SPEI RECIBIDO', 'cents' => 200000],
    ], array_keys(array_fill(0, 5, null)));
    $this->send = fn (string $path, array $rows, ?int $account = null, ?int $ledger = null) => signInWithSecondFactor($s->user)
        ->postJson('/api/ledgers/'.($ledger ?? $s->personal->id).'/'.$path, ['account_id' => $account ?? $s->checking->id, 'rows' => $rows]);
    $this->keep = fn (int $categoryId): array => ['include' => true, 'category_id' => $categoryId, 'client_uuid' => (string) Str::uuid()];
});

it('tells what is new, what is already in the starting balance and what was recorded by hand (IMP-01)', function () {
    $lines = ($this->send)('imports/preview', ($this->file)())->assertOk()->json('data');

    expect(array_column($lines, 'status'))->toBe(['before_start', 'recorded', 'new', 'new', 'new'])
        ->and($lines[1]['match'])->toBe(['id' => $this->byHand->id, 'on' => '2026-12-05'])
        ->and($lines[2]['match'])->toBeNull();
});

it('brings in only what the person keeps, once, and gives the balance to set against the bank (IMP-01)', function () {
    $include = [0 => ($this->keep)($this->coffee->id), 2 => ($this->keep)($this->coffee->id), 3 => ($this->keep)($this->coffee->id), 4 => ($this->keep)($this->extra->id)];

    $first = ($this->send)('imports', ($this->file)($include))->assertCreated()->json('data');
    $again = ($this->send)('imports', ($this->file)($include))->assertCreated()->json('data');

    expect($first)->toBe(['imported' => 3, 'skipped' => 1, 'balance_on' => '2026-12-10', 'balance_cents' => 506000])
        ->and($again)->toMatchArray(['imported' => 0, 'skipped' => 4, 'balance_cents' => 506000])
        ->and(Transaction::query()->whereNotNull('import_key')->count())->toBe(3)
        ->and(Transaction::query()->whereNotNull('import_key')->orderBy('id')->first()->note)->toBe('OXXO 5678')
        ->and(array_column(($this->send)('imports/preview', ($this->file)())->json('data'), 'status'))
        ->toBe(['before_start', 'recorded', 'imported', 'imported', 'imported']);
});

it('suggests the category used last time for the same description (IMP-01)', function () {
    ($this->send)('imports', ($this->file)([2 => ($this->keep)($this->coffee->id)]))->assertCreated();

    $lines = ($this->send)('imports/preview', [['on' => '2026-12-12', 'description' => 'OXXO 9999', 'cents' => -3000]])->assertOk()->json('data');

    expect($lines[0])->toMatchArray(['status' => 'new', 'category_id' => $this->coffee->id]);
});

it('refuses a charge sent to an income category (IMP-01)', function () {
    ($this->send)('imports', ($this->file)([2 => ($this->keep)($this->extra->id)]))
        ->assertUnprocessable()->assertJsonFragment(['message' => 'La categoría no corresponde: los cargos van a un gasto y los abonos a un ingreso.']);

    expect(Transaction::query()->whereNotNull('import_key')->count())->toBe(0);
});

it('leaves payments to a card for the account they came from (IMP-01)', function () {
    $card = $this->s->debtAccount($this->s->card());

    $lines = ($this->send)('imports/preview', [
        ['on' => '2026-12-09', 'description' => 'SU PAGO GRACIAS', 'cents' => 50000],
        ['on' => '2026-12-09', 'description' => 'RESTAURANTE', 'cents' => -32000],
    ], $card->id)->assertOk()->json('data');

    expect(array_column($lines, 'status'))->toBe(['card_credit', 'new']);
});

it('keeps imports in the personal ledger (IMP-01, NFR-05)', function () {
    ($this->send)('imports/preview', ($this->file)(), null, $this->s->business->id)->assertForbidden();
});
