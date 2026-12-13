<?php

namespace App\Http\Controllers\Api;

use App\Enums\EnvelopeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\MoveEnvelopeMoneyRequest;
use App\Http\Requests\StoreEnvelopeRequest;
use App\Http\Requests\UpdateEnvelopeRequest;
use App\Models\Envelope;
use App\Models\Ledger;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Rules\EnvelopeService;
use Illuminate\Http\JsonResponse;

final class EnvelopeController extends Controller
{
    public function __construct(
        private readonly EnvelopeService $_envelopes,
    ) {}

    public function store(StoreEnvelopeRequest $request, Ledger $ledger): JsonResponse
    {
        $envelope = $ledger->envelopes()->create([
            ...$request->safe()->except('type'),
            'type' => $request->enum('type', EnvelopeType::class) ?? EnvelopeType::Goal,
        ]);

        return $this->created($envelope->id);
    }

    public function update(UpdateEnvelopeRequest $request, Ledger $ledger, Envelope $envelope): JsonResponse
    {
        return $this->saved($this->_envelopes->update($envelope, $request->validated(), $request->today()->toDateString())->id);
    }

    /** Sets aside at most what is free and says how much it was (RN-12). */
    public function reserve(MoveEnvelopeMoneyRequest $request, Ledger $ledger, Envelope $envelope, FreeMoneyCalculator $calculator): JsonResponse
    {
        $free = $calculator->calculate($ledger, $request->today())->freeCents;
        $reserved = $this->_envelopes->reserveFromFree($envelope, $request->integer('amount_cents'), $free, $request->today()->toDateString());

        return $this->saved($envelope->id, ['moved_cents' => $reserved]);
    }

    public function release(MoveEnvelopeMoneyRequest $request, Ledger $ledger, Envelope $envelope): JsonResponse
    {
        $released = $this->_envelopes->release($envelope, $request->integer('amount_cents'), $request->today()->toDateString());

        return $this->saved($envelope->id, ['moved_cents' => $released]);
    }
}
