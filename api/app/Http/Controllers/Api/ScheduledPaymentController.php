<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelScheduledPaymentRequest;
use App\Http\Requests\StoreScheduledPaymentRequest;
use App\Http\Requests\UpdateScheduledPaymentRequest;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Services\Agenda\AgendaService;
use Illuminate\Http\JsonResponse;

final class ScheduledPaymentController extends Controller
{
    public function __construct(
        private readonly AgendaService $_agenda,
    ) {}

    public function store(StoreScheduledPaymentRequest $request, Ledger $ledger): JsonResponse
    {
        return $this->created($this->_agenda->schedule($ledger, $request->schedule(), $request->today())->id);
    }

    public function update(UpdateScheduledPaymentRequest $request, Ledger $ledger, ScheduledPayment $scheduledPayment): JsonResponse
    {
        $changes = $request->safe()->except('following');

        return $this->saved($this->_agenda->update($scheduledPayment, $changes, $request->boolean('following'))->id);
    }

    public function destroy(CancelScheduledPaymentRequest $request, Ledger $ledger, ScheduledPayment $scheduledPayment): JsonResponse
    {
        $this->_agenda->cancel($scheduledPayment, $request->boolean('following'));

        return $this->saved($scheduledPayment->id);
    }
}
