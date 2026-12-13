<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MovePaydayRequest;
use App\Http\Requests\PayScheduleRequest;
use App\Http\Requests\StorePayDepositRequest;
use App\Models\Ledger;
use App\Services\Cycles\PayCycleService;
use App\Services\Cycles\PayScheduleService;
use Illuminate\Http\JsonResponse;

final class PayController extends Controller
{
    public function __construct(
        private readonly PayScheduleService $_schedules,
        private readonly PayCycleService $_cycles,
    ) {}

    public function configure(PayScheduleRequest $request, Ledger $ledger): JsonResponse
    {
        $schedule = $this->_schedules->configure($ledger, $request->integer('weekday'), $request->integer('expected_net_cents'), $request->account());

        return $this->saved($schedule->id);
    }

    public function move(MovePaydayRequest $request, Ledger $ledger): JsonResponse
    {
        $schedule = $ledger->paySchedule()->firstOrFail();

        return $this->saved($this->_schedules->movePayday($schedule, $request->string('from')->toString(), $request->string('to')->toString())->id);
    }

    public function deposit(StorePayDepositRequest $request, Ledger $ledger): JsonResponse
    {
        $cycle = $this->_cycles->recordPayDeposit(
            $ledger, $request->integer('net_cents'), $request->day(), $request->deductions(), $request->string('client_uuid')->toString(),
        );

        return $this->created($cycle->pay_transaction_id);
    }
}
