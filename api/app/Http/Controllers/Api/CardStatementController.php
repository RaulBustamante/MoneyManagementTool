<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CardStatementRequest;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Ledger;
use App\Services\Cards\CardStatementService;
use Illuminate\Http\JsonResponse;

final class CardStatementController extends Controller
{
    public function __construct(
        private readonly CardStatementService $_statements,
    ) {}

    public function store(CardStatementRequest $request, Ledger $ledger, Debt $debt): JsonResponse
    {
        return $this->created($this->_statements->register($debt, $request->statementData())->id);
    }

    public function update(CardStatementRequest $request, Ledger $ledger, Debt $debt, CardStatement $statement): JsonResponse
    {
        return $this->saved($this->_statements->correct($statement, $request->statementData())->id);
    }
}
