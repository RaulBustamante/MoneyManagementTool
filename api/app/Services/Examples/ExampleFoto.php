<?php

namespace App\Services\Examples;

use App\Enums\AccountType;
use App\Enums\DebtType;
use App\Enums\Recurrence;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Accounts\AccountService;
use App\Services\Agenda\AgendaService;
use App\Services\Agenda\ScheduleData;
use App\Services\Cycles\PayScheduleService;
use App\Services\Debts\DebtRegistrar;
use App\Services\Debts\DebtRegistration;
use App\Services\Ledgers\CategoryService;

/**
 * The Foto de hoy of the example person, on its first day: a pay every Thursday, three accounts, a card
 * with an expensive rate, two services in the agenda and the business account.
 */
final class ExampleFoto
{
    public const PAY_CENTS = 785000;

    public function __construct(
        private readonly AccountService $_accounts,
        private readonly PayScheduleService $_pay,
        private readonly CategoryService $_categories,
        private readonly AgendaService $_agenda,
        private readonly DebtRegistrar $_debts,
    ) {}

    public function take(Ledger $personal, Ledger $business, ExampleCalendar $calendar): ExampleHousehold
    {
        $on = $calendar->start->toDateString();
        $bank = $this->_accounts->open($personal, ['type' => AccountType::Debit->value, 'name' => 'Banco Norte', 'for_living' => true, 'liquid' => true], 435000, $on);
        $cash = $this->_accounts->open($personal, ['type' => AccountType::Cash->value, 'name' => 'Efectivo', 'for_living' => true, 'liquid' => true], 60000, $on);
        $this->_accounts->open($personal, ['type' => AccountType::Savings->value, 'name' => 'Colchón', 'liquid' => true], 950000, $on);
        $this->_pay->configure($personal, ExampleCalendar::PAYDAY, self::PAY_CENTS, $bank);

        $categories = $this->categories($personal);
        $this->_categories->update($categories['Súper'], ['weekly_budget_cents' => 90000]);
        $this->_categories->update($categories['Gasolina'], ['weekly_budget_cents' => 40000]);
        $this->_categories->update($categories['Comida fuera'], ['weekly_cap_cents' => 30000]);

        $this->_debts->register($personal, new DebtRegistration(DebtType::CreditCard, 'Tarjeta Oro', 894000, $on, creditor: 'Banco de ejemplo', cat: '68.0'), $calendar->start);
        $internet = $this->_agenda->schedule($personal, new ScheduleData(
            $calendar->weekStart(1)->addDays(2)->toDateString(), 65000, 'Internet',
            categoryId: $categories['Servicios']->id, essential: true, recurrence: Recurrence::Monthly,
        ), $calendar->start);
        $this->_agenda->schedule($personal, new ScheduleData(
            $calendar->weekStart(ExampleCalendar::CLOSED_WEEKS)->addDays(8)->toDateString(), 29900, 'Teléfono',
            categoryId: $categories['Servicios']->id, recurrence: Recurrence::Monthly,
        ), $calendar->start);

        $businessCash = $this->_accounts->open($business, ['type' => AccountType::Debit->value, 'name' => 'Cuenta del negocio', 'liquid' => true], 1200000, $on);
        foreach ([$personal, $business] as $ledger) {
            $ledger->forceFill(['setup_completed_at' => now()])->save();
        }

        return new ExampleHousehold($bank, $cash, $businessCash, $categories, $internet);
    }

    /**
     * Names are encrypted (D-07), so they are matched here and not in the query.
     *
     * @return array<string, Category>
     */
    private function categories(Ledger $ledger): array
    {
        return Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('system_key')->orderBy('id')->get()
            ->keyBy(fn (Category $category): string => $category->name)->all();
    }
}
