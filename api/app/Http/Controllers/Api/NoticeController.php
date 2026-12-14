<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNoticesRequest;
use App\Services\Notices\Notice;
use App\Services\Notices\NoticeDispatcher;
use App\Services\Notices\NoticeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class NoticeController extends Controller
{
    public function __construct(
        private readonly NoticeSettings $_settings,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->_settings->of($request->user())]);
    }

    public function update(UpdateNoticesRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return response()->json(['data' => $this->_settings->of($request->user())]);
    }

    /** One on demand, to see how they look and that they do arrive. */
    public function sample(Request $request, NoticeDispatcher $notices): JsonResponse
    {
        $notice = new Notice('sample:'.Str::uuid(), 'Así llegan tus avisos', 'Nunca dicen montos ni a quién le debes.', '/ajustes');

        return response()->json(['data' => ['delivered' => $notices->deliver($request->user(), $notice)]]);
    }
}
