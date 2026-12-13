<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

abstract class Controller
{
    /** @param array<string, mixed> $extra */
    protected function created(int $id, array $extra = []): JsonResponse
    {
        return response()->json(['data' => ['id' => $id, ...$extra]], Response::HTTP_CREATED);
    }

    /** @param array<string, mixed> $extra */
    protected function saved(int $id, array $extra = []): JsonResponse
    {
        return response()->json(['data' => ['id' => $id, ...$extra]]);
    }
}
