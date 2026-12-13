<?php

namespace App\Services\Agenda;

use App\Enums\ScheduledPaymentStatus;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Audit\AuditLogger;
use App\Services\Transactions\ScheduledPaymentSettler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The single agenda of commitments (COM-05, COM-08). A recurring commitment is a series of real rows,
 * created ahead up to a horizon, so each occurrence can be paid, edited or skipped on its own.
 */
final class AgendaService
{
    private const EDITABLE = ['name', 'amount_cents', 'essential', 'category_id'];

    public function __construct(
        private readonly ScheduledPaymentSettler $_settler,
        private readonly AuditLogger $_audit,
    ) {}

    public function schedule(Ledger $ledger, ScheduleData $data, CarbonImmutable $today): ScheduledPayment
    {
        return DB::transaction(function () use ($ledger, $data, $today): ScheduledPayment {
            $first = ScheduledPayment::create([
                'ledger_id' => $ledger->id,
                'debt_id' => $data->debtId,
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'due_on' => $data->dueOn,
                'amount_cents' => $data->amountCents,
                'currency' => $data->currency,
                'essential' => $data->essential,
                'payroll_deducted' => $data->payrollDeducted,
                'recurrence' => $data->recurrence,
                'series_uuid' => $data->recurrence === null ? null : (string) Str::uuid(),
                'series_anchor_on' => $data->recurrence === null ? null : $data->dueOn,
                'sequence' => $data->recurrence === null ? null : $data->firstSequence,
                'sequence_total' => $data->recurrence === null ? null : $data->sequenceTotal,
            ]);
            if ($first->recurrence !== null) {
                $this->extendSeries($first, $data->firstSequence, $today);
            }

            return $first;
        });
    }

    /**
     * Keeps every live series filled up to the horizon. Runs daily; repeating it changes nothing.
     */
    public function extendAll(CarbonImmutable $today): int
    {
        $created = 0;
        $latest = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->whereNotNull('series_uuid')
            ->groupBy('series_uuid')
            ->selectRaw('MAX(id) AS id');
        $firstSequences = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->whereNotNull('series_uuid')
            ->groupBy('series_uuid')
            ->selectRaw('series_uuid, MIN(sequence) AS first_sequence')
            ->pluck('first_sequence', 'series_uuid');

        ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->whereIn('id', $latest)
            ->where(fn (Builder $q) => $q->whereNull('sequence_total')->orWhereColumn('sequence', '<', 'sequence_total'))
            ->chunkById(200, function ($rows) use (&$created, $today, $firstSequences): void {
                foreach ($rows as $row) {
                    $created += $this->extendSeries($row, (int) $firstSequences[$row->series_uuid], $today);
                }
            });

        return $created;
    }

    /**
     * Edits one occurrence or this and the ones that follow. The due date only moves the occurrence
     * itself: the rest of the series keeps its rhythm.
     *
     * @param  array<string, mixed>  $changes
     */
    public function update(ScheduledPayment $payment, array $changes, bool $following): ScheduledPayment
    {
        $this->assertEditable($payment);

        return DB::transaction(function () use ($payment, $changes, $following): ScheduledPayment {
            $shared = array_intersect_key($changes, array_flip(self::EDITABLE));
            $rows = $following ? $this->followingOpen($payment)->get() : collect([$payment]);
            foreach ($rows as $row) {
                $row->fill($shared);
                if ($row->id === $payment->id && isset($changes['due_on'])) {
                    $row->due_on = $changes['due_on'];
                }
                $row->save();
            }
            $this->_settler->refresh($rows->pluck('id')->all());
            $this->_audit->record($payment, 'updated', ['following' => $following]);

            return $payment->refresh();
        });
    }

    /**
     * Takes a commitment out of the agenda, or ends its series from here on. What was already paid stays.
     */
    public function cancel(ScheduledPayment $payment, bool $following): void
    {
        $this->assertEditable($payment);

        DB::transaction(function () use ($payment, $following): void {
            if ($following && $payment->series_uuid !== null) {
                ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
                    ->where('series_uuid', $payment->series_uuid)
                    ->update(['sequence_total' => $payment->sequence - 1]);
                $this->followingOpen($payment)->get()->each->delete();
            } else {
                $payment->delete();
            }
            $this->_audit->record($payment, 'cancelled', ['following' => $following]);
        });
    }

    private function extendSeries(ScheduledPayment $latest, int $firstSequence, CarbonImmutable $today): int
    {
        $until = $today->addDays((int) config('solvencia.agenda_horizon_days'))->toDateString();
        $anchor = CarbonImmutable::parse($latest->series_anchor_on->toDateString());
        $created = 0;
        for ($sequence = $latest->sequence + 1; $latest->sequence_total === null || $sequence <= $latest->sequence_total; $sequence++) {
            $dueOn = $latest->recurrence->dateAt($anchor, $sequence - $firstSequence)->toDateString();
            if ($dueOn > $until) {
                break;
            }
            ScheduledPayment::create([
                'ledger_id' => $latest->ledger_id,
                'debt_id' => $latest->debt_id,
                'category_id' => $latest->category_id,
                'name' => $latest->debt_id === null ? $latest->name : null,
                'due_on' => $dueOn,
                'amount_cents' => $latest->amount_cents,
                'currency' => $latest->currency,
                'essential' => $latest->essential,
                'payroll_deducted' => $latest->payroll_deducted,
                'recurrence' => $latest->recurrence,
                'series_uuid' => $latest->series_uuid,
                'series_anchor_on' => $latest->series_anchor_on,
                'sequence' => $sequence,
                'sequence_total' => $latest->sequence_total,
            ]);
            $created++;
        }

        return $created;
    }

    /** @return Builder<ScheduledPayment> */
    private function followingOpen(ScheduledPayment $payment): Builder
    {
        $query = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class);

        return $payment->series_uuid === null
            ? $query->whereKey($payment->id)
            : $query->where('series_uuid', $payment->series_uuid)
                ->where('sequence', '>=', $payment->sequence)
                ->where('status', '!=', ScheduledPaymentStatus::Paid->value);
    }

    private function assertEditable(ScheduledPayment $payment): void
    {
        if ($payment->card_statement_id !== null) {
            throw new \DomainException('A card payment changes with its statement.');
        }
        if ($payment->status === ScheduledPaymentStatus::Paid) {
            throw new \DomainException('A paid commitment is not edited; void the movement that paid it.');
        }
    }
}
