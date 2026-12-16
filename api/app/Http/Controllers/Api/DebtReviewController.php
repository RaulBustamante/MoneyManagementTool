<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewDebtRequest;
use App\Models\Debt;
use App\Models\Ledger;
use App\Services\Debts\DebtProductivity;
use Illuminate\Http\JsonResponse;

/** INV-04: checks a debt against the four conditions of a positive debt and marks it. */
final class DebtReviewController extends Controller
{
    public function __invoke(ReviewDebtRequest $request, Ledger $ledger, Debt $debt, DebtProductivity $productivity): JsonResponse
    {
        return $this->saved($debt->id, $productivity->review($debt, $request->numbers(), $request->today()));
    }
}
