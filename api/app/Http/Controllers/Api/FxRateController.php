<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFxRateRequest;
use App\Services\Fx\FxRevaluationService;
use Illuminate\Http\JsonResponse;

final class FxRateController extends Controller
{
    public function store(StoreFxRateRequest $request, FxRevaluationService $rates): JsonResponse
    {
        $rate = $rates->setRate(
            $request->user(), $request->string('currency')->toString(), $request->string('rate')->toString(), $request->day(),
        );

        return $this->created($rate->id);
    }
}
