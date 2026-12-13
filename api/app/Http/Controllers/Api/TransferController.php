<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransferRequest;
use App\Models\Ledger;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

final class TransferController extends Controller
{
    public function store(StoreTransferRequest $request, Ledger $ledger, TransactionComposer $composer, TransactionService $transactions): JsonResponse
    {
        $transfer = $transactions->record($composer->transfer(
            $request->account('from_account_id'), $request->account('to_account_id'),
            $request->integer('amount_cents'), $request->day(), $request->string('client_uuid')->toString(),
        ));

        return $this->created($transfer->id);
    }
}
