<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use App\Services\Overview\OverviewBuilder;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OverviewController extends Controller
{
    public function __invoke(Request $request, Ledger $ledger, OverviewBuilder $overview): JsonResponse
    {
        return response()->json(['data' => $overview->build($ledger, UserClock::today($request->user()))]);
    }
}
