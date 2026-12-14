<?php

namespace App\Services\Notices;

use App\Enums\ScheduledPaymentStatus;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WishItem;
use App\Services\Cycles\CycleCloseService;
use App\Services\Cycles\PayCycleService;
use Carbon\CarbonImmutable;

/**
 * Which notices correspond to someone at this moment of their day. It only reads: what was already sent
 * is the business of NoticeDispatcher.
 */
final class NoticePlanner
{
    private const MORNING = '09:00';

    private const CLOSE_FROM = '19:00';

    private const NIGHT = '22:00';

    public function __construct(
        private readonly PayCycleService $_cycles,
        private readonly CycleCloseService $_closes,
    ) {}

    /**
     * @param  CarbonImmutable  $now  the time where the person is (D-16)
     * @return list<Notice>
     */
    public function dueAt(User $user, CarbonImmutable $now): array
    {
        $time = $now->format('H:i');
        if ($time < self::MORNING || $time >= self::NIGHT) {
            return [];
        }

        $ledgers = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('user_id', $user->id)->get();
        $today = $now->startOfDay();
        $notices = $this->payments($ledgers->modelKeys(), $today);

        $personal = $ledgers->first(fn (Ledger $ledger): bool => $ledger->isPersonal());
        if ($personal === null || $personal->setup_completed_at === null) {
            return $notices;
        }

        return array_values(array_filter([
            ...$notices,
            $this->payday($personal, $today),
            $time >= self::CLOSE_FROM ? $this->close($personal, $today) : null,
            $this->wish($personal, $now),
            $user->daily_reminder && $time >= $user->daily_reminder_at ? $this->record($personal, $today) : null,
        ]));
    }

    /**
     * Payroll deductions are left out: they pay themselves.
     *
     * @param  list<int>  $ledgerIds
     * @return list<Notice>
     */
    private function payments(array $ledgerIds, CarbonImmutable $today): array
    {
        $tomorrow = $today->addDay()->toDateString();
        $yesterday = $today->subDay()->toDateString();
        $days = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('ledger_id', $ledgerIds)
            ->whereIn('status', [ScheduledPaymentStatus::Pending, ScheduledPaymentStatus::Partial])
            ->where('payroll_deducted', false)
            ->whereBetween('due_on', [$yesterday, $tomorrow.' 23:59:59'])
            ->pluck('due_on')
            ->countBy(fn (\DateTimeInterface $day): string => $day->format('Y-m-d'));

        $notices = [];
        $due = $days->get($tomorrow, 0);
        if ($due > 0) {
            $notices[] = new Notice("due:{$tomorrow}", $due === 1 ? 'Mañana vence un pago' : "Mañana vencen {$due} pagos", 'Déjalo listo hoy y evita recargos.', '/compromisos');
        }
        $late = $days->get($yesterday, 0);
        if ($late > 0) {
            $notices[] = new Notice("late:{$yesterday}", $late === 1 ? 'Ayer venció un pago' : "Ayer vencieron {$late} pagos", 'Si ya lo pagaste, regístralo. Si no, hazlo hoy.', '/compromisos');
        }

        return $notices;
    }

    private function payday(Ledger $ledger, CarbonImmutable $today): ?Notice
    {
        if (! PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->exists()
            || ! $this->_cycles->window($ledger, $today)->isPaydayToday) {
            return null;
        }

        return new Notice("payday:{$today->toDateString()}", 'Hoy cobras: dale destino', 'Cuando llegue tu pago, regístralo y repártelo antes de gastarlo.', '/hoy');
    }

    private function close(Ledger $ledger, CarbonImmutable $today): ?Notice
    {
        $week = $this->_closes->pending($ledger, $today);

        return $week === null ? null : new Notice("close:{$week->from}", "Cierra tu semana {$week->isoWeek}", 'Son cuatro pasos cortos y empiezas la nueva con números confiables.', '/cierre');
    }

    /** The pause of "Lo pienso 24 horas" is over (AVI-04). */
    private function wish(Ledger $ledger, CarbonImmutable $now): ?Notice
    {
        $ready = WishItem::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->pending()
            ->whereBetween('decide_after', [$now->utc()->subDay(), $now->utc()])
            ->orderByDesc('decide_after')->value('id');

        return $ready === null ? null : new Notice("wish:{$ready}", 'Ya pasaron tus 24 horas', '¿Todavía lo quieres? Decide con calma.', '/quiero');
    }

    /** Only on the days when nothing was recorded (AVI-03). */
    private function record(Ledger $ledger, CarbonImmutable $today): ?Notice
    {
        $hasRecorded = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where('created_at', '>=', $today->utc())
            ->exists();

        return $hasRecorded ? null : new Notice("record:{$today->toDateString()}", '¿Gastaste algo hoy?', 'Regístralo ahora, en diez segundos. Si no gastaste, muy bien.', '/hoy');
    }
}
