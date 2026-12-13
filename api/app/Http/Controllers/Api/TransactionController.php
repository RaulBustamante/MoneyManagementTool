<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionIndexRequest;
use App\Http\Requests\VoidTransactionRequest;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\Transactions\TransactionHistory;
use App\Services\Transactions\TransactionPresenter;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

final class TransactionController extends Controller
{
    public function index(TransactionIndexRequest $request, Ledger $ledger, TransactionHistory $history, TransactionPresenter $presenter): JsonResponse
    {
        $page = $history->page($ledger, $request->string('filter', 'all')->toString());

        return response()->json([
            'data' => array_map(fn (Transaction $t): array => $presenter->present($t), $page->items()),
            'next_cursor' => $page->nextCursor()?->encode(),
        ]);
    }

    public function void(VoidTransactionRequest $request, Ledger $ledger, Transaction $transaction, TransactionService $transactions): JsonResponse
    {
        if (! $transaction->type->isVoidable()) {
            throw new \DomainException('That movement is not voided by hand.');
        }

        return $this->saved($transactions->void($transaction, $request->input('reason') ?? 'Sin motivo', $request->user()->id)->id);
    }
}
