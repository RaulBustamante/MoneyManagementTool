<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\Transactions\ExpenseService;
use Illuminate\Http\JsonResponse;

final class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $_expenses,
    ) {}

    public function store(ExpenseRequest $request, Ledger $ledger): JsonResponse
    {
        $expense = $this->_expenses->record($ledger, $request->expense(), $request->today(), $request->payment(), $request->envelope());

        return $this->created($expense->id);
    }

    public function update(ExpenseRequest $request, Ledger $ledger, Transaction $transaction): JsonResponse
    {
        return $this->saved($this->_expenses->correct($transaction, $request->expense())->id);
    }
}
