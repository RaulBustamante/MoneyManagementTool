<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RevalueAccountRequest;
use App\Models\Account;
use App\Models\Ledger;
use App\Services\Accounts\AccountService;
use App\Services\Wealth\WealthBoard;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Fase 3 · Patrimonio (INV-01 to INV-07). */
final class WealthController extends Controller
{
    public function index(Request $request, Ledger $ledger, WealthBoard $board): JsonResponse
    {
        abort_unless($ledger->isPersonal(), 404);

        return response()->json(['data' => $board->build($ledger, UserClock::today($request->user()))]);
    }

    public function revalue(RevalueAccountRequest $request, Ledger $ledger, Account $account, AccountService $accounts): JsonResponse
    {
        $valuation = $accounts->revalue(
            $account, $request->integer('value_cents'), $request->today()->toDateString(), $request->string('client_uuid')->toString(),
        );

        return $this->saved($account->id, ['valuation_id' => $valuation?->id]);
    }
}
