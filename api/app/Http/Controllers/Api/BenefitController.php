<?php

namespace App\Http\Controllers\Api;

use App\Enums\AllocationDestination;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReceiveBenefitRequest;
use App\Http\Requests\StoreBenefitRequest;
use App\Models\Benefit;
use App\Models\Ledger;
use App\Services\Ledgers\BenefitService;
use Illuminate\Http\JsonResponse;

final class BenefitController extends Controller
{
    public function store(StoreBenefitRequest $request, Ledger $ledger): JsonResponse
    {
        return $this->created($ledger->benefits()->create($request->validated())->id);
    }

    public function receive(ReceiveBenefitRequest $request, Ledger $ledger, Benefit $benefit, BenefitService $benefits): JsonResponse
    {
        $received = $benefits->receive(
            $ledger, $benefit, $request->account(), $request->integer('amount_cents'), $request->day(), $request->string('client_uuid')->toString(),
            $request->enum('destination', AllocationDestination::class) ?? AllocationDestination::KeepFree, $request->today(),
        );

        return $this->created($received['income']->id, ['moved_cents' => $received['moved_cents']]);
    }

    public function destroy(Ledger $ledger, Benefit $benefit): JsonResponse
    {
        $benefit->delete();

        return $this->saved($benefit->id);
    }
}
