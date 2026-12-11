<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FreeMoneyResource;
use App\Models\Ledger;
use App\Services\FreeMoney\FreeMoneyCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class FreeMoneyController extends Controller
{
    public function __construct(
        private readonly FreeMoneyCalculator $_calculator,
    ) {}

    public function __invoke(Request $request, Ledger $ledger): FreeMoneyResource
    {
        Gate::authorize('view', $ledger);
        abort_unless($ledger->isPersonal(), 404);

        $today = CarbonImmutable::now($request->user()->timezone)->startOfDay();

        return new FreeMoneyResource($this->_calculator->calculate($ledger, $today));
    }
}
