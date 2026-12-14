<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PushSubscriptionRequest;
use App\Services\Notices\NoticeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PushSubscriptionController extends Controller
{
    public function __construct(
        private readonly NoticeSettings $_settings,
    ) {}

    public function store(PushSubscriptionRequest $request): JsonResponse
    {
        $device = $this->_settings->addDevice(
            $request->user(), $request->string('endpoint')->toString(),
            $request->string('keys.p256dh')->toString(), $request->string('keys.auth')->toString(),
        );

        return $this->created($device->id);
    }

    /** The browser knows its address, not the id of the record. */
    public function destroy(Request $request): Response
    {
        $this->_settings->removeDevice($request->user(), $request->string('endpoint')->toString());

        return response()->noContent();
    }
}
