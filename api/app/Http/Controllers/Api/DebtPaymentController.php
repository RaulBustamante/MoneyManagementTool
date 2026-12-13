<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Debt;
use App\Models\Ledger;
use App\Services\Debts\DebtPaymentService;
use Illuminate\Http\JsonResponse;

final class DebtPaymentController extends Controller
{
    public function store(StoreDebtPaymentRequest $request, Ledger $ledger, Debt $debt, DebtPaymentService $payments): JsonResponse
    {
        $payment = $payments->pay(
            $ledger, $debt, $request->account(), $request->integer('amount_cents'), $request->day(), $request->today(),
            $request->string('client_uuid')->toString(), $request->payment(), $request->envelope(), $request->parts(),
        );

        return $this->created($payment->id);
    }
}
