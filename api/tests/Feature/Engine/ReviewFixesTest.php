<?php

use App\Enums\DebtType;
use App\Enums\EnvelopeType;
use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemCategory;
use App\Models\Cycle;
use App\Models\InstallmentPlan;
use App\Models\PaySchedule;
use App\Models\ScheduledPayment;
use App\Models\Transaction;
use App\Services\Cards\CardStatementService;
use App\Services\Cards\StatementData;
use App\Services\Cycles\PayCycleService;
use App\Services\Fx\FxService;
use App\Services\Ledgers\DebtService;
use App\Services\Transactions\InvalidTransaction;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

/*
 * Cases found by the adversarial review of stage 1 (11-dic-2026).
 */

it('reserves only the newest statement when an older one was left unpaid (RN-01, RN-02)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $s->statement($card, new StatementData('2026-11-02', '2026-11-16', 100000, 100000));
    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 140000, 140000));

    $free = $s->free();

    expect($free->cardReserveCents)->toBe(140000)
        ->and(ScheduledPayment::query()->whereNotNull('superseded_by_statement_id')->count())->toBe(1);
});

it('splits a payment larger than the statement: the rest consumes purchases after the cut (D-19)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 125000, '2026-12-01');
    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 125000, 125000));
    $food = $s->category('Comida fuera');
    $s->record($s->compose()->expense($cardAccount, $food, 50000, '2026-12-14'));
    $before = $s->free('2026-12-15')->freeCents;

    $statement = ScheduledPayment::query()->whereNotNull('card_statement_id')->sole();
    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 175000, '2026-12-15', $statement));
    $after = $s->free('2026-12-15');

    expect($after->freeCents)->toBe($before)
        ->and($after->cardReserveCents)->toBe(0)
        ->and(envelopeBalance($card))->toBe(0)
        ->and($statement->refresh()->status)->toBe(ScheduledPaymentStatus::Paid);
});

it('applies a loose card payment to the open statement first (RN-01, RN-05)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 500000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 125000, '2026-12-01');
    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 125000, 125000));
    $before = $s->free('2026-12-15')->freeCents;

    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 125000, '2026-12-15'));

    expect($s->free('2026-12-15')->freeCents)->toBe($before)
        ->and(ScheduledPayment::query()->whereNotNull('card_statement_id')->sole()->status)->toBe(ScheduledPaymentStatus::Paid);
});

it('still counts payments that fell due while the pay is late (RN-09)', function () {
    $s = Scenario::create();
    app(PayCycleService::class)->recordPayDeposit($s->personal, 300000, '2026-12-10');
    $s->scheduled(40000, '2026-12-18');

    $free = $s->free('2026-12-19');

    expect($free->cycle->isPayOverdue)->toBeTrue()
        ->and($free->duePaymentsCents)->toBe(40000);
});

it('moves the payday when the pay arrives a few days early, so the cycle keeps its length (MOT-05)', function () {
    $s = Scenario::create();
    $cycles = app(PayCycleService::class);

    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-16');
    $window = $cycles->window($s->personal, CarbonImmutable::parse('2026-12-17'));

    expect($window->startedOn)->toBe('2026-12-16')
        ->and($window->nextPayday)->toBe('2026-12-24')
        ->and($window->isPaydayToday)->toBeFalse()
        ->and(PaySchedule::query()->sole()->exceptions)->toBe(['2026-12-17' => '2026-12-16']);
});

it('bills installments from the registered cuts whatever the capture order (RN-05, TC-042)', function () {
    $s = Scenario::create();
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->statement($card, new StatementData('2027-01-03', '2027-01-15', 0, 0));
    $s->statement($card, new StatementData('2027-02-03', '2027-02-15', 0, 0));

    $s->record($s->compose()->installmentPurchase($cardAccount, $s->category('Tecnología'), 780000, 12, '2026-12-20'));
    app(CardStatementService::class)->syncInstallments($card);

    expect(InstallmentPlan::query()->sole()->billed_count)->toBe(2)
        ->and(envelopeBalance($card))->toBe(130000);
});

it('refuses a replay that reuses a client uuid for a different transaction (OFF-02)', function () {
    $s = Scenario::create();
    $uuid = (string) Str::uuid();
    $coffee = $s->category('Café');
    $s->record($s->compose()->expense($s->checking, $coffee, 5500, '2026-12-14', clientUuid: $uuid));

    expect(fn () => $s->record($s->compose()->expense($s->checking, $coffee, 9900, '2026-12-14', clientUuid: $uuid)))
        ->toThrow(InvalidTransaction::class);
});

it('does not edit one side of a linked pair or an installment purchase', function () {
    $s = Scenario::create();
    $cash = $s->account('Caja del negocio', ledger: $s->business);
    $s->opening($cash, 100000);
    [, $personal] = $s->record($s->composeBusiness()->ownerDraw($cash, $s->checking, 50000, '2026-12-14'));
    $cardAccount = $s->debtAccount($s->card());
    $purchase = $s->record($s->compose()->installmentPurchase($cardAccount, $s->category('Tecnología'), 120000, 6, '2026-12-14'));
    $transactions = app(TransactionService::class);

    expect(fn () => $transactions->amend($personal, $s->compose()->income($s->checking, $s->salary, 1000, '2026-12-14'), 'Edición'))
        ->toThrow(InvalidTransaction::class)
        ->and(fn () => $transactions->amend($purchase, $s->compose()->expense($cardAccount, $s->category('Otro'), 1000, '2026-12-14'), 'Edición'))
        ->toThrow(InvalidTransaction::class);
});

it('keeps the cycle when the pay deposit is edited, and a retried edit records nothing new (RN-09, RN-18)', function () {
    $s = Scenario::create();
    $cycle = app(PayCycleService::class)->recordPayDeposit($s->personal, 785000, '2026-12-10');
    $pay = Transaction::query()->findOrFail($cycle->pay_transaction_id);
    $transactions = app(TransactionService::class);
    $replacement = fn () => $s->compose()->payrollPay($s->checking, $s->salary, 790000, '2026-12-10', clientUuid: '0d4f3a52-7d7e-4a8a-9a3e-6b1f9c2e8d11');

    $first = $transactions->amend($pay, $replacement, 'Monto corregido');
    $retry = $transactions->amend($pay->refresh(), $replacement, 'Monto corregido');

    expect($retry->id)->toBe($first->id)
        ->and(Cycle::query()->sole()->pay_transaction_id)->toBe($first->id)
        ->and(naturalCents($s->checking))->toBe(790000)
        ->and(app(PayCycleService::class)->window($s->personal, CarbonImmutable::parse('2026-12-14'))->startedOn)->toBe('2026-12-10');
});

it('records charges of a USD card balanced in MXN (RN-07, RN-10)', function () {
    $s = Scenario::create();
    app(FxService::class)->setManualRate($s->user->id, 'USD', '18.37', '2026-12-01');
    $card = app(DebtService::class)->open($s->personal, DebtType::CreditCard, 'Tarjeta en dólares', ['currency' => 'USD']);

    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 2000, 2000, interestCents: 1733, interestVatCents: 277));
    $charges = Transaction::query()->where('type', 'card_charges')->sole();

    expect($charges->postings()->sum('amount_mxn_cents'))->toEqual(0)
        ->and(naturalCents($s->debtAccount($card)))->toBe(2010);
});

it('stops counting a commitment that was deleted (RN-02)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 100000);
    $due = $s->scheduled(30000, '2026-12-16');
    expect($s->free()->freeCents)->toBe(70000);

    $due->delete();

    expect($s->free()->freeCents)->toBe(100000);
});

it('settles a commitment and takes the money set aside for it, so nothing stays subtracted (RN-01)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 200000);
    $rent = $s->scheduled(80000, '2026-12-16', ['name' => 'Renta de ejemplo']);
    $envelope = $s->envelope('Renta', EnvelopeType::Custom, 80000);

    $s->record($s->compose()->expense($s->checking, $s->category('Vivienda'), 80000, '2026-12-14', payment: $rent, fromEnvelope: $envelope));
    $free = $s->free();

    expect($rent->refresh()->status)->toBe(ScheduledPaymentStatus::Paid)
        ->and($free->duePaymentsCents)->toBe(0)
        ->and($free->envelopesCents)->toBe(0)
        ->and($free->freeCents)->toBe(120000);
});

it('refuses to pay a card from another card (RN-05)', function () {
    $s = Scenario::create();
    $cardA = $s->debtAccount($s->card('Tarjeta A'));
    $cardB = $s->debtAccount($s->card('Tarjeta B'));

    expect(fn () => $s->composeDebt()->cardPayment($cardB, $cardA, 1000, '2026-12-14'))->toThrow(InvalidTransaction::class);
});

it('keeps interest of the loan as an expense in MXN when the loan pays from MXN (RN-07)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 50000);
    $loanAccount = $s->debtAccount($s->loan());
    $s->opening($loanAccount, 30000);

    $s->record($s->composeDebt()->loanPayment($s->checking, $loanAccount, 10000, 1724, 276, 0, '2026-12-14'));

    expect(categorySpent($s->systemCategory(SystemCategory::Interest)))->toBe(1724)
        ->and(naturalCents($loanAccount))->toBe(20000);
});
