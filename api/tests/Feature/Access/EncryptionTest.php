<?php

use Illuminate\Support\Facades\DB;
use Tests\Support\Scenario;

it('stores creditors, institutions, notes and commitment names encrypted (TC-034, NFR-04)', function () {
    $s = Scenario::create();
    $s->checking->update(['institution' => 'Banco de ejemplo']);
    $loan = $s->loan();
    $income = $s->record($s->compose()->income($s->checking, $s->salary, 1000, '2026-12-14', note: 'Nota privada'));
    $due = $s->scheduled(1000, '2026-12-16', ['name' => 'Renta de ejemplo']);
    $raw = fn (string $table, int $id, string $column) => (string) DB::table($table)->where('id', $id)->value($column);

    expect($raw('accounts', $s->checking->id, 'institution'))->not->toContain('Banco')
        ->and($raw('debts', $loan->id, 'creditor'))->not->toContain('Financiera')
        ->and($raw('transactions', $income->id, 'note'))->not->toContain('Nota')
        ->and($raw('scheduled_payments', $due->id, 'name'))->not->toContain('Renta')
        ->and($due->refresh()->name)->toBe('Renta de ejemplo')
        ->and($loan->refresh()->creditor)->toBe('Financiera de ejemplo');
});
