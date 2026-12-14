<?php

use App\Enums\AccountType;
use App\Enums\EnvelopeType;
use App\Models\FxRate;
use App\Services\Cards\StatementData;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

/*
 * The app works the free amount out on its own when there is no network (OFF-02). These cases also run
 * there (app/src/lib/pending.test.ts): if one side changes a rule, its tests fail (D-08).
 */
dataset('expenses the app also works out', function () {
    $cases = json_decode(file_get_contents(dirname(__DIR__, 4).'/app/src/lib/rule-cases.json'), true, flags: JSON_THROW_ON_ERROR);

    return array_combine(array_column($cases, 'name'), array_map(fn (array $case): array => [$case], $cases));
});

it('gives the same figures as the app (TC-031, D-08)', function (array $case) {
    $this->travelTo('2026-12-14 18:00:00');
    $s = Scenario::create();
    $week = new WeekFlow($s);
    foreach ($case['rates'] ?? [] as $currency => $rate) {
        FxRate::create(['user_id' => $s->user->id, 'currency' => $currency, 'rate' => $rate, 'rate_on' => '2026-12-10', 'source' => 'manual']);
    }

    $accounts = [];
    foreach ($case['accounts'] as $name => $data) {
        if ($data['type'] === 'credit_card') {
            $card = $s->card($name);
            if (isset($data['statement'])) {
                $cents = $data['statement']['cents'];
                $s->statement($card, new StatementData($data['statement']['cut_on'], $data['statement']['due_on'], $cents, $cents));
            }
            $accounts[$name] = $card->account_id;
        } else {
            $account = $s->account($name, AccountType::from($data['type']), $data['for_living'], $data['currency'] ?? 'MXN');
            $s->opening($account, $data['balance_cents']);
            $accounts[$name] = $account->id;
        }
    }
    $categories = [];
    foreach ($case['categories'] as $name => $data) {
        $category = $s->category($name, isset($data['weekly_budget_cents']), $data['weekly_cap_cents'] ?? null);
        if (isset($data['weekly_budget_cents'])) {
            $s->essentialBudget($category, $data['weekly_budget_cents']);
        }
        $categories[$name] = $category->id;
    }
    $envelopes = array_map(fn (array $data): int => $s->envelope('Apartado', EnvelopeType::Goal, $data['balance_cents'])->id, $case['envelopes'] ?? []);
    $commitments = array_map(fn (array $data): int => $s->scheduled($data['amount_cents'], $data['due_on'])->id, $case['commitments'] ?? []);
    $find = fn (string $key, int $id): ?array => collect($week->overview($key))->firstWhere('id', $id);

    expect($week->overview('free.free_cents'))->toBe($case['free']['before']);

    $expense = $case['expense'];
    $week->post('expenses', array_filter([
        'account_id' => $accounts[$expense['account']],
        'category_id' => $categories[$expense['category']],
        'amount_cents' => $expense['amount_cents'],
        'occurred_on' => $expense['occurred_on'] ?? '2026-12-14',
        'planned' => true,
        'installment_months' => $expense['installment_months'] ?? null,
        'envelope_id' => isset($expense['envelope']) ? $envelopes[$expense['envelope']] : null,
        'scheduled_payment_id' => isset($expense['commitment']) ? $commitments[$expense['commitment']] : null,
    ], fn (mixed $value): bool => $value !== null))->assertCreated();

    expect($week->overview('free.free_cents'))->toBe($case['free']['after'])
        ->and($find('categories', $categories[$expense['category']])['spent_cents'])->toBe($case['spent_after']);
    if (isset($case['account_after'])) {
        expect($find('accounts', $accounts[$expense['account']])['balance_cents'])->toBe($case['account_after']);
    }
    if (isset($case['envelope_after'])) {
        expect($find('envelopes', $envelopes[$expense['envelope']])['balance_cents'])->toBe($case['envelope_after']);
    }
    if (isset($case['commitment_after'])) {
        expect($find('agenda', $commitments[$expense['commitment']])['remaining_cents'] ?? 0)->toBe($case['commitment_after']);
    }
})->with('expenses the app also works out');
