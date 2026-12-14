<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AllocatePayRequest;
use App\Http\Requests\AllocationRulesRequest;
use App\Models\Ledger;
use App\Services\Allocation\AllocationRulebook;
use App\Services\Allocation\AllocationService;
use Illuminate\Http\JsonResponse;

final class AllocationController extends Controller
{
    public function store(AllocatePayRequest $request, Ledger $ledger, AllocationService $allocations): JsonResponse
    {
        $cycle = $allocations->confirm($ledger, $request->integer('rest_cents'), $request->today(), $request->string('client_uuid')->toString());

        return $this->created($cycle->id);
    }

    public function rules(AllocationRulesRequest $request, Ledger $ledger, AllocationRulebook $rules): JsonResponse
    {
        $rule = $rules->change($ledger, $request->shares(), $request->idOrNull('reserve_account_id'), $request->idOrNull('cap_category_id'), $request->today());

        return $this->saved($rule->id);
    }
}
