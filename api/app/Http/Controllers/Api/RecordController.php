<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Http\Resources\EnvelopeResource;
use App\Http\Resources\ScheduledPaymentResource;
use App\Models\Account;
use App\Models\Envelope;
use App\Models\ScheduledPayment;
use Illuminate\Support\Facades\Gate;

/**
 * Read endpoints for single records. Another user's id answers 404 (global scope) and,
 * if anything slipped past it, 403 (policy) (NFR-05, TC-033).
 */
final class RecordController extends Controller
{
    public function account(Account $account): AccountResource
    {
        Gate::authorize('view', $account);

        return new AccountResource($account);
    }

    public function scheduledPayment(ScheduledPayment $scheduledPayment): ScheduledPaymentResource
    {
        Gate::authorize('view', $scheduledPayment);

        return new ScheduledPaymentResource($scheduledPayment);
    }

    public function envelope(Envelope $envelope): EnvelopeResource
    {
        Gate::authorize('view', $envelope);

        return new EnvelopeResource($envelope);
    }
}
