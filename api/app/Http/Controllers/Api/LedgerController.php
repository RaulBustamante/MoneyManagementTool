<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLedgerRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerResource;
use App\Models\Ledger;
use Illuminate\Http\JsonResponse;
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

    /** Progress of the Foto de hoy (ONB-02), the income tax estimate (NEG-02) and how the business splits a sale (NEG-03). */
    public function update(UpdateLedgerRequest $request, Ledger $ledger): JsonResponse
    {
        $ledger->fill($request->safe()->only(['setup_step', 'income_tax_bp', 'owner_draw_bp', 'profit_bp']));
        if ($request->has('setup_completed')) {
            $ledger->setup_completed_at ??= now();
        }
        $ledger->save();

        return $this->saved($ledger->id);
    }
}
