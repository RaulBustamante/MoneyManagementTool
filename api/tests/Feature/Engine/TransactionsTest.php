<?php

use App\Enums\AccountType;
use App\Enums\LedgerType;
use App\Enums\ScheduledPaymentStatus;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Transaction;
use App\Services\Balances\AccountBalanceService;
use App\Services\Balances\CategorySpendingService;
use App\Services\Cards\StatementData;
use App\Services\Cycles\PayCycleService;
use App\Services\Fx\FxService;
use App\Services\Transactions\InvalidTransaction;
use App\Services\Transactions\PayrollDeduction;
use App\Services\Transactions\PostingLine;
use App\Services\Transactions\TransactionDraft;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

it('rejects postings that do not add up to zero (RN-01)', function () {
    $s = Scenario::create();
    $draft = new TransactionDraft($s->personal->id, TransactionType::Adjustment, '2026-12-14',
        [new PostingLine($s->checking->id, null, 1000)], (string) Str::uuid());

    expect(fn () => $s->record($draft))->toThrow(InvalidTransaction::class);
});

it('rejects an account from another ledger', function () {
    $s = Scenario::create();
    $businessCash = $s->account('Caja del negocio', ledger: $s->business);
    $draft = new TransactionDraft($s->personal->id, TransactionType::Transfer, '2026-12-14',
        [new PostingLine($s->checking->id, null, -1000), new PostingLine($businessCash->id, null, 1000)], (string) Str::uuid());

    expect(fn () => $s->record($draft))->toThrow(InvalidTransaction::class);
});

it('records each client uuid only once, for offline replays (OFF-02)', function () {
    $s = Scenario::create();
    $draft = $s->compose()->income($s->checking, $s->salary, 10000, '2026-12-14', clientUuid: (string) Str::uuid());

    $first = $s->record($draft);
    $second = $s->record($draft);

    expect($second->id)->toBe($first->id)->and(Posting::query()->count())->toBe(2);
});

it('gives every ledger its equity accounts (RN-21, LIB-01)', function () {
    $s = Scenario::create();
    $keys = fn (Ledger $ledger) => Account::query()->where('ledger_id', $ledger->id)->whereNotNull('system_key')->pluck('system_key')->map->value->sort()->values()->all();

    expect($s->personal->type)->toBe(LedgerType::Personal)
        ->and($s->business->type)->toBe(LedgerType::Business)
        ->and($s->business->name)->toBe('Mi negocio')
        ->and($keys($s->personal))->toBe(['business_investment', 'opening_equity', 'owner_contributions', 'owner_draws'])
        ->and($keys($s->business))->toBe(['opening_equity', 'owner_contributions', 'owner_draws', 'vat_payable']);
});

it('records pay before the payroll deduction (TC-002, RN-06)', function () {
    $s = Scenario::create();
    $loan = $s->loan('Crédito de nómina', payroll: true);
    $loanAccount = $s->debtAccount($loan);
    $s->opening($loanAccount, 500000);
    $due = $s->scheduled(52000, '2026-12-17', ['debt_id' => $loan->id, 'name' => null, 'payroll_deducted' => true]);

    expect($s->free()->duePaymentsCents)->toBe(0);

    app(PayCycleService::class)->recordPayDeposit($s->personal, 785000, '2026-12-17', [new PayrollDeduction($loanAccount, 42000, 10000, $due)]);

    expect(categorySpent($s->salary))->toBe(-837000)
        ->and(naturalCents($loanAccount))->toBe(458000)
        ->and(categorySpent($s->systemCategory(SystemCategory::Interest)))->toBe(10000)
        ->and($due->refresh()->status)->toBe(ScheduledPaymentStatus::Paid)
        ->and(naturalCents($s->checking))->toBe(785000);
});

it('treats a loan as cash plus liability, never income (TC-007, RN-04)', function () {
    $s = Scenario::create();
    $loanAccount = $s->debtAccount($s->loan());

    $s->record($s->composeDebt()->loanDisbursement($s->checking, $loanAccount, 300000, '2026-12-14'));

    expect(naturalCents($s->checking))->toBe(300000)
        ->and(naturalCents($loanAccount))->toBe(300000)
        ->and(Posting::query()->whereNotNull('category_id')->count())->toBe(0);
});

it('splits a loan payment into capital, interest and VAT (TC-008, RN-07)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 200000);
    $loanAccount = $s->debtAccount($s->loan());
    $s->opening($loanAccount, 500000);

    $s->record($s->composeDebt()->loanPayment($s->checking, $loanAccount, 80000, 17241, 2759, 0, '2026-12-14'));

    expect(naturalCents($loanAccount))->toBe(420000)
        ->and(categorySpent($s->systemCategory(SystemCategory::Interest)) + categorySpent($s->systemCategory(SystemCategory::InterestVat)))->toBe(20000)
        ->and(naturalCents($s->checking))->toBe(100000);
});

it('links an owner draw across ledgers without touching business profit (TC-009, RN-08, RN-21)', function () {
    $s = Scenario::create();
    $cash = $s->account('Caja del negocio', ledger: $s->business);
    $s->opening($cash, 576000);

    [$business, $personal] = $s->record($s->composeBusiness()->ownerDraw($cash, $s->checking, 180000, '2026-12-14'));

    expect($business->transfer_group_id)->toBe($personal->transfer_group_id)
        ->and(naturalCents($cash))->toBe(396000)
        ->and(app(AccountBalanceService::class)->of($s->systemAccount(SystemAccount::OwnerDraws, $s->business))['cents'])->toBe(180000)
        ->and(Posting::query()->where('transaction_id', $business->id)->whereNotNull('category_id')->count())->toBe(0)
        ->and(categorySpent($s->systemCategory(SystemCategory::OwnerDrawIncome)))->toBe(-180000)
        ->and(naturalCents($s->checking))->toBe(180000);

    app(TransactionService::class)->void($personal, 'Retiro duplicado');

    expect($business->refresh()->isVoided())->toBeTrue()->and(naturalCents($cash))->toBe(576000);
});

it('keeps the USD amount, the rate, its date and its source (TC-017, RN-10)', function () {
    $s = Scenario::create();
    app(FxService::class)->setManualRate($s->user->id, 'USD', '18.20', '2026-12-14');
    $usd = $s->account('Cuenta en dólares', currency: 'USD');
    $coffee = $s->category('Café');

    $t = $s->record($s->compose()->expense($usd, $coffee, 2000, '2026-12-14'));
    $posting = Posting::query()->where('transaction_id', $t->id)->whereNotNull('account_id')->sole();

    expect($posting->amount_cents)->toBe(-2000)
        ->and($posting->currency)->toBe('USD')
        ->and($posting->fx_rate)->toBe('18.200000')
        ->and($posting->fx_date->toDateString())->toBe('2026-12-14')
        ->and($posting->fx_source)->toBe('manual')
        ->and($posting->amount_mxn_cents)->toBe(-36400)
        ->and(categorySpent($coffee))->toBe(36400);
});

it('voids an expense: it stops counting and leaves a trace (TC-018, RN-18)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 100000);
    $coffee = $s->category('Café');
    $t = $s->record($s->compose()->expense($s->checking, $coffee, 5500, '2026-12-14'));

    app(TransactionService::class)->void($t, 'Lo registré dos veces');

    expect($s->free()->freeCents)->toBe(100000)
        ->and(categorySpent($coffee))->toBe(0)
        ->and(Transaction::query()->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'voided')->sole()->changes)->toBe(['type' => 'expense'])
        ->and($t->refresh()->void_reason)->toBe('Lo registré dos veces')
        ->and((string) DB::table('transactions')->where('id', $t->id)->value('void_reason'))->not->toContain('registré');
});

it('recalculates the free amount and caps after an edit (TC-019, RN-19)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 300000);
    $food = $s->category('Comida fuera', weeklyCapCents: 80000);
    $spending = app(CategorySpendingService::class);
    $t = $s->record($s->compose()->expense($s->checking, $food, 30000, '2026-12-11'));

    expect($s->free()->freeCents)->toBe(270000)
        ->and($spending->capRemaining($food, '2026-12-10', '2026-12-14'))->toBe(50000);

    app(TransactionService::class)->amend($t, $s->compose()->expense($s->checking, $food, 20000, '2026-12-11'), 'Monto corregido');

    expect($s->free()->freeCents)->toBe(280000)
        ->and($spending->capRemaining($food, '2026-12-10', '2026-12-14'))->toBe(60000)
        ->and(Transaction::query()->whereNotNull('replaces_transaction_id')->count())->toBe(1);
});

it('books card charges on the cut date and matches the bank balance (TC-043, RN-07)', function () {
    $s = Scenario::create();
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 500000, '2026-12-01');

    $s->statement($card, new StatementData('2026-12-02', '2026-12-16', 520000, 520000, interestCents: 17241, interestVatCents: 2759));
    $charges = Transaction::query()->where('type', TransactionType::CardCharges->value)->sole();

    expect($charges->occurred_on->toDateString())->toBe('2026-12-02')
        ->and(categorySpent($s->systemCategory(SystemCategory::Interest)))->toBe(17241)
        ->and(categorySpent($s->systemCategory(SystemCategory::InterestVat)))->toBe(2759)
        ->and(naturalCents($cardAccount))->toBe(520000);
});

it('voids a card purchase and a debt payment without double reversal (TC-046, RN-18)', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 300000);
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $food = $s->category('Comida fuera');
    $baseline = $s->free()->freeCents;
    $transactions = app(TransactionService::class);

    $purchase = $s->record($s->compose()->expense($cardAccount, $food, 50000, '2026-12-14'));
    $transactions->void($purchase, 'Compra duplicada');
    $transactions->void($purchase->refresh(), 'Compra duplicada');

    expect($s->free()->freeCents)->toBe($baseline)
        ->and($s->free()->cardReserveCents)->toBe(0)
        ->and(naturalCents($cardAccount))->toBe(0)
        ->and(AuditLog::query()->where('action', 'voided')->count())->toBe(1);

    $loanAccount = $s->debtAccount($s->loan());
    $s->opening($loanAccount, 100000);
    $due = $s->scheduled(20000, '2026-12-16', ['debt_id' => $loanAccount->debt->id, 'name' => null]);
    $payment = $s->record($s->composeDebt()->loanPayment($s->checking, $loanAccount, 20000, 0, 0, 0, '2026-12-14', $due));

    expect($due->refresh()->status)->toBe(ScheduledPaymentStatus::Paid);

    $transactions->void($payment, 'Abono equivocado');

    expect($due->refresh()->status)->toBe(ScheduledPaymentStatus::Pending)
        ->and($due->paid_cents)->toBe(0)
        ->and(naturalCents($loanAccount))->toBe(100000);
});

it('records collected VAT as a liability, not income (TC-051, NEG-01)', function () {
    $s = Scenario::create();
    $cash = $s->account('Caja del negocio', ledger: $s->business);
    $sales = $s->systemCategory(SystemCategory::Sales, $s->business);

    $s->record($s->composeBusiness()->businessSale($cash, $sales, 600000, 96000, '2026-12-14'));

    expect(naturalCents($cash))->toBe(696000)
        ->and(categorySpent($sales))->toBe(-600000)
        ->and(naturalCents($s->systemAccount(SystemAccount::VatPayable, $s->business)))->toBe(96000);
});

it('refuses a sale with VAT in the personal ledger', function () {
    $s = Scenario::create();

    expect(fn () => $s->composeBusiness()->businessSale($s->checking, $s->salary, 1000, 160, '2026-12-14'))
        ->toThrow(InvalidTransaction::class);
});

it('refuses transfers that should be debt payments', function () {
    $s = Scenario::create();
    $cardAccount = $s->debtAccount($s->card());

    expect(fn () => $s->compose()->transfer($s->checking, $cardAccount, 1000, '2026-12-14'))
        ->toThrow(InvalidTransaction::class)
        ->and($cardAccount->type)->toBe(AccountType::CreditCard);
});
