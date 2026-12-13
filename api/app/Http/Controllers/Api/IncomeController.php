<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncomeRequest;
use App\Models\Ledger;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

final class IncomeController extends Controller
{
    public function store(StoreIncomeRequest $request, Ledger $ledger, TransactionComposer $composer, TransactionService $transactions): JsonResponse
    {
        $income = $transactions->record($composer->income(
            $request->account(), $request->category(), $request->integer('amount_cents'), $request->day(),
            $request->input('note'), $request->string('client_uuid')->toString(),
        ));

        return $this->created($income->id);
    }
}
