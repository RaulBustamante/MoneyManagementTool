<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use App\Services\Debts\PaidOffDebts;
use Illuminate\Http\JsonResponse;

/** COM-09: the debts already paid off, with what they cost. */
final class PaidOffDebtController extends Controller
{
    public function __invoke(Ledger $ledger, PaidOffDebts $debts): JsonResponse
    {
        return response()->json(['data' => $debts->of($ledger)]);
    }
}
