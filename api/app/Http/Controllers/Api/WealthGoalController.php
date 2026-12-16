<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWealthGoalRequest;
use App\Http\Requests\UpdateWealthGoalRequest;
use App\Models\Ledger;
use App\Models\WealthGoal;
use App\Services\Wealth\WealthGoalService;
use Illuminate\Http\JsonResponse;

/** INV-03: goals to buy something worth having, such as the down payment of a lot. */
final class WealthGoalController extends Controller
{
    public function __construct(
        private readonly WealthGoalService $_goals,
    ) {}

    public function store(StoreWealthGoalRequest $request, Ledger $ledger): JsonResponse
    {
        return $this->created($this->_goals->create($ledger, $request->validated())->id);
    }

    public function update(UpdateWealthGoalRequest $request, Ledger $ledger, WealthGoal $wealthGoal): JsonResponse
    {
        return $this->saved($this->_goals->update($wealthGoal, $request->validated())->id);
    }
}
