<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShowStatementsRequest;
use App\Models\Ledger;
use App\Services\Statements\MonthlyStatements;
use Illuminate\Http\JsonResponse;

/** EST-01 to EST-03, NIV-04: the numbers of a month. */
final class StatementController extends Controller
{
    public function __invoke(ShowStatementsRequest $request, Ledger $ledger, MonthlyStatements $statements): JsonResponse
    {
        return response()->json(['data' => $statements->build($ledger, $request->month(), $request->today())]);
    }
}
