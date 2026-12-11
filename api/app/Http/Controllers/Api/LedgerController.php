<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerResource;
use App\Models\Ledger;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class LedgerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return LedgerResource::collection(Ledger::query()->orderBy('id')->get());
    }

    public function accounts(Ledger $ledger): AnonymousResourceCollection
    {
        Gate::authorize('view', $ledger);

        return AccountResource::collection($ledger->accounts()->orderBy('id')->paginate(100));
    }
}
