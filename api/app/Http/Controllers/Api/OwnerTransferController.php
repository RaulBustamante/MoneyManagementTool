<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OwnerTransferRequest;
use App\Models\Ledger;
use App\Services\Ledgers\OwnerTransferService;
use Illuminate\Http\JsonResponse;

final class OwnerTransferController extends Controller
{
    public function __construct(
        private readonly OwnerTransferService $_transfers,
    ) {}

    public function draw(OwnerTransferRequest $request, Ledger $ledger): JsonResponse
    {
        [$business] = $this->_transfers->draw(
            $request->account('business_account_id'), $request->personalAccount(), $request->integer('amount_cents'), $request->day(),
            $request->string('client_uuid')->toString(),
        );

        return $this->created($business->id);
    }

    public function contribute(OwnerTransferRequest $request, Ledger $ledger): JsonResponse
    {
        [$personal] = $this->_transfers->contribute(
            $request->personalAccount(), $request->account('business_account_id'), $request->integer('amount_cents'), $request->day(),
            $request->string('client_uuid')->toString(),
        );

        return $this->created($personal->id);
    }
}
