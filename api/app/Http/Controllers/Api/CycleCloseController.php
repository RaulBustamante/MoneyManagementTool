<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CloseWeekRequest;
use App\Models\Ledger;
use App\Services\Cycles\CycleCloseService;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CycleCloseController extends Controller
{
    public function __construct(
        private readonly CycleCloseService $_closes,
    ) {}

    public function index(Ledger $ledger): JsonResponse
    {
        return response()->json(['data' => $this->_closes->history($ledger)]);
    }

    /** The week waiting to be closed, or null when there is none. */
    public function pending(Request $request, Ledger $ledger): JsonResponse
    {
        return response()->json(['data' => $this->_closes->review($ledger, UserClock::today($request->user()))]);
    }

    public function store(CloseWeekRequest $request, Ledger $ledger): JsonResponse
    {
        $week = $this->_closes->close(
            $ledger, $request->string('from')->toString(), $request->today(),
            $request->input('adjustment'), $request->filled('previous_met') ? $request->boolean('previous_met') : null,
        );

        return $this->created($week->id);
    }
}
