<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDebtRequest;
use App\Http\Requests\UpdateDebtRequest;
use App\Models\Debt;
use App\Models\Ledger;
use App\Services\Debts\DebtDetail;
use App\Services\Debts\DebtEditor;
use App\Services\Debts\DebtRegistrar;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DebtController extends Controller
{
    public function store(StoreDebtRequest $request, Ledger $ledger, DebtRegistrar $registrar): JsonResponse
    {
        return $this->created($registrar->register($ledger, $request->registration(), $request->today())->id);
    }

    public function show(Request $request, Ledger $ledger, Debt $debt, DebtDetail $detail): JsonResponse
    {
        return response()->json(['data' => $detail->build($debt, UserClock::today($request->user()))]);
    }

    public function update(UpdateDebtRequest $request, Ledger $ledger, Debt $debt, DebtEditor $editor): JsonResponse
    {
        return $this->saved($editor->update($debt, $request->validated())->id);
    }
}
