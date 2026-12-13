<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReconcileAccountRequest;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Models\Ledger;
use App\Services\Accounts\AccountService;
use Illuminate\Http\JsonResponse;

final class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $_accounts,
    ) {}

    public function store(StoreAccountRequest $request, Ledger $ledger): JsonResponse
    {
        $account = $this->_accounts->open(
            $ledger, $request->safe()->except('balance_cents'), $request->integer('balance_cents'), $request->today()->toDateString(),
        );

        return $this->created($account->id);
    }

    public function update(UpdateAccountRequest $request, Ledger $ledger, Account $account): JsonResponse
    {
        return $this->saved($this->_accounts->update($account, $request->validated())->id);
    }

    public function reconcile(ReconcileAccountRequest $request, Ledger $ledger, Account $account): JsonResponse
    {
        $adjustment = $this->_accounts->reconcile(
            $account, $request->integer('balance_cents'), $request->today()->toDateString(),
            $request->input('reason'), $request->string('client_uuid')->toString(),
        );

        return $this->saved($account->id, ['adjustment_id' => $adjustment?->id]);
    }
}
