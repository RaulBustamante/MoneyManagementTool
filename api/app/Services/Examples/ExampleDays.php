<?php

namespace App\Services\Examples;

use App\Enums\SystemCategory;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\WishItem;
use App\Services\Ledgers\LedgerDirectory;
use App\Services\Ledgers\OwnerTransferService;
use App\Services\Transactions\BusinessComposer;
use App\Services\Transactions\ExpenseData;
use App\Services\Transactions\ExpenseService;
use App\Services\Transactions\TransactionService;
use App\Services\Wishes\WishListService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * What the example person does on an ordinary day: spend, think a purchase over, sell something in the
 * business. Weeks 0 and 1 are the starting point of the benefits (4.3); in weeks 2 and 3 they spend
 * about a third less without planning, which is what the method aims for.
 */
final class ExampleDays
{
    /**
     * Week => list of [day of the week, category, pesos, planned, note]. The coffee is paid in cash.
     */
    public const SPENDING = [
        0 => [[0, 'Súper', 640, true, null], [1, 'Café', 55, false, null], [2, 'Comida fuera', 420, false, 'Antojo de la noche']],
        1 => [
            [1, 'Súper', 870, true, null], [2, 'Café', 55, false, null], [3, 'Comida fuera', 380, false, 'Salí tarde'],
            [4, 'Gasolina', 400, true, null], [4, 'Café', 55, false, null], [5, 'Otro', 1150, false, 'Regalo de cumpleaños'],
            [6, 'Farmacia', 230, true, null], [6, 'Café', 55, false, null],
        ],
        2 => [
            [1, 'Súper', 910, true, null], [2, 'Café', 55, false, null], [3, 'Gasolina', 400, true, null],
            [4, 'Comida fuera', 290, true, null], [5, 'Para ti', 450, true, null], [5, 'Otro', 800, false, 'Audífonos en oferta'],
            [6, 'Café', 55, false, null], [6, 'Comida fuera', 110, false, 'Tacos con el equipo'],
        ],
        3 => [
            [1, 'Súper', 880, true, null], [2, 'Café', 55, false, null], [3, 'Gasolina', 400, true, null],
            [3, 'Comida fuera', 260, true, null], [4, 'Casa', 700, false, 'Foco y extensión'], [5, 'Café', 55, false, null],
            [6, 'Comida fuera', 70, false, null],
        ],
        4 => [[1, 'Súper', 600, true, null], [2, 'Café', 55, false, null], [3, 'Comida fuera', 180, true, null], [5, 'Gasolina', 400, true, null]],
    ];

    public function __construct(
        private readonly ExpenseService $_expenses,
        private readonly WishListService $_wishes,
        private readonly TransactionService $_transactions,
        private readonly BusinessComposer $_business,
        private readonly OwnerTransferService $_owner,
        private readonly LedgerDirectory $_directory,
    ) {}

    public function live(Ledger $personal, Ledger $business, ExampleHousehold $home, ExampleCalendar $calendar, CarbonImmutable $day): void
    {
        $week = $calendar->week($day);
        $offset = $calendar->offset($day);
        $on = $day->toDateString();

        if ($week === 1 && $offset === 2) {
            $this->spend($personal, $home, $day, 'Servicios', 650, true, null, paysInternet: true);
        }
        foreach (self::SPENDING[$week] ?? [] as [$at, $category, $pesos, $planned, $note]) {
            if ($at === $offset) {
                $this->spend($personal, $home, $day, $category, $pesos, $planned, $note);
            }
        }

        match ([$week, $offset]) {
            [1, 3] => $this->_transactions->record($this->_business->businessSale(
                $home->businessCash, $this->_directory->systemCategory($business->id, SystemCategory::Sales), 600000, 96000, $on, (string) Str::uuid(), note: 'Cliente de ejemplo',
            )),
            [2, 1] => $this->_transactions->record($this->_business->businessExpense(
                $home->businessCash, $this->businessCategory($business, 'Servidor y dominios'), 35000, 5600, $on, null, (string) Str::uuid(),
            )),
            [2, 4] => $this->_owner->draw($home->businessCash, $home->bank, 180000, $on, (string) Str::uuid()),
            [3, 2] => $this->_wishes->add($personal, 'Chamarra', 185000, $home->category('Para ti')->id),
            [3, 4] => $this->discardWhatWasPending($personal),
            [4, 1] => $this->_wishes->add($personal, 'Audífonos para correr', 129900, $home->category('Otro')->id),
            default => null,
        };
    }

    private function spend(Ledger $ledger, ExampleHousehold $home, CarbonImmutable $day, string $category, int $pesos, bool $planned, ?string $note, bool $paysInternet = false): void
    {
        $from = $category === 'Café' ? $home->cash : $home->bank;
        $this->_expenses->record(
            $ledger,
            new ExpenseData($from, $home->category($category), $pesos * 100, $day->toDateString(), (string) Str::uuid(), $planned, $note),
            $day,
            $paysInternet ? $home->internet : null,
        );
    }

    private function discardWhatWasPending(Ledger $ledger): void
    {
        foreach (WishItem::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->whereNull('decided_at')->get() as $item) {
            $this->_wishes->discard($item);
        }
    }

    private function businessCategory(Ledger $business, string $name): Category
    {
        return Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $business->id)->whereNull('system_key')->get()
            ->firstOrFail(fn (Category $category): bool => $category->name === $name);
    }
}
