<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Examples\ExampleDataEraser;
use App\Services\Examples\ExampleDataLoader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Four made-up weeks to try the app with, and the one tap that takes them back. */
final class ExampleDataController extends Controller
{
    public function store(Request $request, ExampleDataLoader $loader): JsonResponse
    {
        $loader->load($request->user());

        return response()->json(['data' => ['example_data' => true]], 201);
    }

    public function destroy(Request $request, ExampleDataEraser $eraser): JsonResponse
    {
        $eraser->erase($request->user());

        return response()->json(['data' => ['example_data' => false]]);
    }
}
