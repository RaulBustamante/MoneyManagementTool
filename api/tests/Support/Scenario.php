<?php

namespace Tests\Support;

use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Enums\DebtType;
use App\Enums\EnvelopeType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\EssentialBudget;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\ScheduledPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Cards\CardStatementService;
use App\Services\Cards\StatementData;
use App\Services\FreeMoney\FreeMoney;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Ledgers\DebtService;
use App\Services\Ledgers\LedgerDirectory;
use App\Services\Ledgers\LedgerProvisioner;
use App\Services\Transactions\BusinessComposer;
use App\Services\Transactions\DebtComposer;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionDraft;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;

/**
 * Synthetic fixtures (NFR-11): one owner with a personal and a business ledger, paid every Thursday.
 * The default "today" is Monday 14-dic-2026 with payday on Thursday 17, as in the prototype.
 */
final class Scenario
{
    public User $user;

    public Ledger $personal;

    public Ledger $business;

    public Account $checking;

    public Category $salary;

    public static function create(): self
    {
        $s = new self;
        $s->user = User::factory()->create();
        ['personal' => $s->personal, 'business' => $s->business] = app(LedgerProvisioner::class)->provision($s->user);
        $s->checking = $s->account('Cuenta de nómina');
        $s->salary = app(LedgerDirectory::class)->systemCategory($s->personal->id, SystemCategory::Salary);
        PaySchedule::create([
            'ledger_id' => $s->personal->id,
            'weekday' => 4,
            'expected_net_cents' => 785000,
            'account_id' => $s->checking->id,
            'category_id' => $s->salary->id,
        ]);

        return $s;
    }

    public function account(string $name, AccountType $type = AccountType::Debit, bool $forLiving = true, string $currency = 'MXN', bool $liquid = true, ?Ledger $ledger = null): Account
    {
        return Account::create([
            'ledger_id' => ($ledger ?? $this->personal)->id,
            'type' => $type,
            'name' => $name,
            'currency' => $currency,
            'for_living' => $forLiving,
            'liquid' => $liquid,
        ]);
    }

    public function category(string $name, bool $essential = false, ?int $weeklyCapCents = null, CategoryKind $kind = CategoryKind::Expense, ?Ledger $ledger = null): Category
    {
        return Category::create([
            'ledger_id' => ($ledger ?? $this->personal)->id,
            'kind' => $kind,
            'name' => $name,
            'essential' => $essential,
            'weekly_cap_cents' => $weeklyCapCents,
        ]);
    }

    /** One of the categories every ledger starts with, or a new one. */
    public function named(string $name): Category
    {
        return Category::query()->withoutGlobalScopes()->where('ledger_id', $this->personal->id)->where('name', $name)->first()
            ?? $this->category($name);
    }

    public function essentialBudget(Category $category, int $weeklyCents): EssentialBudget
    {
        return EssentialBudget::create(['ledger_id' => $category->ledger_id, 'category_id' => $category->id, 'weekly_cents' => $weeklyCents]);
    }

    public function card(string $name = 'Tarjeta de ejemplo'): Debt
    {
        return app(DebtService::class)->open($this->personal, DebtType::CreditCard, $name, ['creditor' => 'Banco de ejemplo']);
    }

    public function loan(string $name = 'Préstamo de ejemplo', bool $payroll = false): Debt
    {
        return app(DebtService::class)->open($this->personal, DebtType::Loan, $name, ['creditor' => 'Financiera de ejemplo', 'payroll_deducted' => $payroll]);
    }

    public function envelope(string $name, EnvelopeType $type = EnvelopeType::DebtExtra, int $depositCents = 0, string $on = '2026-12-10'): Envelope
    {
        $envelope = Envelope::create(['ledger_id' => $this->personal->id, 'type' => $type, 'name' => $name]);
        if ($depositCents > 0) {
            EnvelopeEntry::create(['ledger_id' => $this->personal->id, 'envelope_id' => $envelope->id, 'amount_cents' => $depositCents, 'entry_on' => $on, 'reason' => 'reserve']);
        }

        return $envelope;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function scheduled(int $cents, string $dueOn, array $attributes = []): ScheduledPayment
    {
        return ScheduledPayment::create(array_merge([
            'ledger_id' => $this->personal->id,
            'name' => 'Compromiso de ejemplo',
            'due_on' => $dueOn,
            'amount_cents' => $cents,
        ], $attributes));
    }

    public function statement(Debt $card, StatementData $data): void
    {
        app(CardStatementService::class)->register($card, $data);
    }

    public function opening(Account $account, int $naturalCents, string $on = '2026-12-10'): Transaction
    {
        return $this->record($this->compose()->openingBalance($account, $naturalCents, $on));
    }

    /**
     * @param  TransactionDraft|list<TransactionDraft>  $draft
     * @return ($draft is TransactionDraft ? Transaction : list<Transaction>)
     */
    public function record(TransactionDraft|array $draft): Transaction|array
    {
        $service = app(TransactionService::class);

        return is_array($draft) ? $service->recordGroup($draft) : $service->record($draft);
    }

    public function composeDebt(): DebtComposer
    {
        return app(DebtComposer::class);
    }

    public function composeBusiness(): BusinessComposer
    {
        return app(BusinessComposer::class);
    }

    public function compose(): TransactionComposer
    {
        return app(TransactionComposer::class);
    }

    public function free(string $today = '2026-12-14'): FreeMoney
    {
        return app(FreeMoneyCalculator::class)->calculate($this->personal, CarbonImmutable::parse($today));
    }

    public function debtAccount(Debt $debt): Account
    {
        return Account::query()->withoutGlobalScopes()->findOrFail($debt->account_id);
    }

    public function systemCategory(SystemCategory $key, ?Ledger $ledger = null): Category
    {
        return app(LedgerDirectory::class)->systemCategory(($ledger ?? $this->personal)->id, $key);
    }

    public function systemAccount(SystemAccount $key, ?Ledger $ledger = null): Account
    {
        return app(LedgerDirectory::class)->systemAccount(($ledger ?? $this->personal)->id, $key);
    }

    public function confirmTwoFactor(): void
    {
        $this->user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['codigo-de-recuperacion'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
    }
}
