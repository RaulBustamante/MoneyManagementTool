<?php

use App\Enums\AccountType;
use App\Enums\BenefitType;
use App\Enums\CategoryKind;
use App\Enums\EnvelopeType;
use App\Enums\SystemCategory;
use App\Models\Benefit;
use App\Models\EnvelopeEntry;
use App\Models\InstallmentPlan;
use App\Models\ScheduledPayment;
use App\Services\Balances\AccountBalanceService;
use App\Services\Cards\StatementData;
use App\Services\Fx\FxService;
use App\Services\Rules\EnvelopeService;
use Tests\Support\Scenario;

function statementPayment(int $debtId): ScheduledPayment
{
    return ScheduledPayment::query()->where('debt_id', $debtId)->whereNotNull('card_statement_id')->latest('id')->firstOrFail();
}

it('computes the free amount line by line (TC-001, RN-02)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 600000);
    $s->scheduled(35000, '2026-12-15', ['name' => 'Internet']);
    $loan = $s->loan();
    $s->scheduled(60000, '2026-12-16', ['debt_id' => $loan->id, 'name' => null]);
    $card = $s->card();
    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 125000, 125000));
    $s->essentialBudget($s->category('Súper', essential: true), 140000);
    $s->envelope('Abono extra', EnvelopeType::DebtExtra, 80000);

    $free = $s->free();

    expect($free->livingCents)->toBe(600000)
        ->and($free->duePaymentsCents)->toBe(95000)
        ->and($free->cardReserveCents)->toBe(125000)
        ->and($free->essentialPendingCents)->toBe(140000)
        ->and($free->envelopesCents)->toBe(80000)
        ->and($free->freeCents)->toBe(160000)
        ->and($free->cycle->nextPayday)->toBe('2026-12-17');
});

it('counts a payment due on payday in the cycle that ends (TC-003, RN-09)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 300000);
    $s->scheduled(65000, '2026-12-17');
    $s->scheduled(40000, '2026-12-18');

    $thursday = $s->free('2026-12-17');

    expect($s->free('2026-12-14')->freeCents)->toBe(235000)
        ->and($thursday->freeCents)->toBe(235000)
        ->and($thursday->cycle->isPaydayToday)->toBeTrue();
});

it('reserves a card purchase after the cut on top of the statement, and payments do not move the free amount (TC-004, RN-02, RN-05)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 125000, '2026-12-01');
    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 125000, 125000));
    $food = $s->category('Comida fuera', weeklyCapCents: 80000);
    $before = $s->free('2026-12-15')->freeCents;

    $s->record($s->compose()->expense($cardAccount, $food, 50000, '2026-12-14'));
    $afterPurchase = $s->free('2026-12-15');

    expect($afterPurchase->freeCents)->toBe($before - 50000)
        ->and($afterPurchase->cardReserveCents)->toBe(175000)
        ->and(categorySpent($food))->toBe(50000);

    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 125000, '2026-12-15', statementPayment($card->id)));
    expect($s->free('2026-12-15')->freeCents)->toBe($before - 50000);

    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 50000, '2026-12-15'));
    $final = $s->free('2026-12-15');

    expect($final->freeCents)->toBe($before - 50000)
        ->and($final->cardReserveCents)->toBe(0)
        ->and(envelopeBalance($card))->toBe(0)
        ->and(naturalCents($cardAccount))->toBe(0);
});

it('lets an essential expense use its reserved budget first (TC-005)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 300000);
    $groceries = $s->category('Súper', essential: true);
    $s->essentialBudget($groceries, 90000);
    $start = $s->free()->freeCents;

    $s->record($s->compose()->expense($s->checking, $groceries, 64000, '2026-12-14'));
    expect($s->free()->freeCents)->toBe($start);

    $s->record($s->compose()->expense($s->checking, $groceries, 40000, '2026-12-14'));
    expect($s->free()->freeCents)->toBe($start - 14000);
});

it('ignores an expected benefit until it is deposited (TC-006, RN-03)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 100000);
    Benefit::create(['ledger_id' => $s->personal->id, 'type' => BenefitType::Aguinaldo, 'expected_cents' => 1200000, 'expected_on' => '2026-12-18']);

    expect($s->free()->freeCents)->toBe(100000);

    $bonus = $s->category('Aguinaldo', kind: CategoryKind::Income);
    $s->record($s->compose()->income($s->checking, $bonus, 1200000, '2026-12-18'));

    expect($s->free('2026-12-18')->freeCents)->toBe(1300000);
});

it('only sets aside what is free (TC-012, RN-12)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 80000);
    $extra = $s->envelope('Abono extra');

    $reserved = app(EnvelopeService::class)->reserveFromFree($extra, 400000, $s->free()->freeCents, '2026-12-14');

    expect($reserved)->toBe(80000)->and($s->free()->freeCents)->toBe(0);
});

it('shows a negative free amount when commitments exceed the money (TC-014)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 100000);
    $s->scheduled(155000, '2026-12-16');

    expect($s->free()->freeCents)->toBe(-55000);
});

it('does not add a statement payment to the purchases it already includes (TC-041, RN-02)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 75000, '2026-12-01');
    $food = $s->category('Comida fuera');

    $s->record($s->compose()->expense($cardAccount, $food, 50000, '2026-12-14'));
    expect($s->free('2026-12-14')->cardReserveCents)->toBe(50000);

    $s->statement($card, new StatementData('2027-01-03', '2027-01-06', 125000, 125000));
    $atStatement = $s->free('2027-01-04');
    expect($atStatement->cardReserveCents)->toBe(125000);

    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 125000, '2027-01-05', statementPayment($card->id)));
    $after = $s->free('2027-01-05');

    expect($after->freeCents)->toBe($atStatement->freeCents)
        ->and($after->cardReserveCents)->toBe(0)
        ->and(envelopeBalance($card))->toBe(0);
});

it('books installments in full but reserves only each billed installment (TC-042, RN-05)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $phone = $s->category('Tecnología');
    $before = $s->free()->freeCents;

    $s->record($s->compose()->installmentPurchase($cardAccount, $phone, 780000, 12, '2026-12-14', 'Celular'));

    expect($s->free()->freeCents)->toBe($before)
        ->and(categorySpent($phone))->toBe(780000)
        ->and(naturalCents($cardAccount))->toBe(780000);

    $beforeStatement = $s->free('2027-01-04')->freeCents;
    $s->statement($card, new StatementData('2027-01-03', '2027-01-06', 65000, 65000));
    $plan = InstallmentPlan::query()->sole();

    expect($s->free('2027-01-04')->freeCents)->toBe($beforeStatement - 65000)
        ->and($plan->monthly_cents)->toBe(65000)
        ->and($plan->billed_count)->toBe(1);
});

it('values a living USD account at today\'s rate and restates the books (TC-044, RN-10)', function () {
    $s = Scenario::create();
    $fx = app(FxService::class);
    $fx->setManualRate($s->user->id, 'USD', '17.00', '2026-12-10');
    $usd = $s->account('Cuenta en dólares', currency: 'USD');
    $s->opening($usd, 10000, '2026-12-10');
    $fx->setManualRate($s->user->id, 'USD', '18.00', '2026-12-14');

    $free = $s->free();
    $line = collect($free->lines)->firstWhere('account_id', $usd->id);

    expect($free->livingCents)->toBe(180000)
        ->and($line['rate'])->toBe('18.000000')
        ->and($line['rate_on'])->toBe('2026-12-14')
        ->and($free->isStale())->toBeFalse();

    $s->record($s->compose()->fxRevaluation($usd, $fx->quote('USD', '2026-12-14', $s->user->id), '2026-12-14'));

    expect(app(AccountBalanceService::class)->of($usd))->toBe(['cents' => 10000, 'mxn' => 180000])
        ->and(categorySpent($s->systemCategory(SystemCategory::FxDifference)))->toBe(-10000);
});

it('marks the free amount for update when a rate is missing (D-08)', function () {
    $s = Scenario::create();
    $s->account('Cuenta en dólares', currency: 'USD');

    expect($s->free()->isStale())->toBeTrue()->and($s->free()->missingRates)->toBe(['USD']);
});

it('moves the cushion by transfer, without an envelope (TC-045, RN-14)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 300000);
    $reserve = $s->account('Reserva', AccountType::Savings, forLiving: false);
    $before = $s->free()->freeCents;

    $s->record($s->compose()->transfer($s->checking, $reserve, 78500, '2026-12-14'));

    expect($s->free()->freeCents)->toBe($before - 78500)
        ->and(EnvelopeEntry::query()->count())->toBe(0)
        ->and(naturalCents($reserve))->toBe(78500);
});

it('keeps a weekly cap inside the free amount (RN-11)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 200000);
    $s->category('Para ti', weeklyCapCents: 40000);

    expect($s->free()->freeCents)->toBe(200000);
});
