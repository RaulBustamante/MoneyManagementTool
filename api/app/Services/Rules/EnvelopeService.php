<?php

namespace App\Services\Rules;

use App\Enums\EnvelopeType;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Support\Money;

final class EnvelopeService
{
    /**
     * RN-12: only what is free can be set aside. Returns the amount actually reserved.
     * The free amount is in MXN, so only MXN envelopes are fed this way.
     */
    public function reserveFromFree(Envelope $envelope, int $requestedCents, int $freeCents, string $on): int
    {
        if ($envelope->type === EnvelopeType::CardPayment) {
            throw new \DomainException('Card envelopes are fed by card purchases, not by hand.');
        }
        if ($envelope->currency !== Money::BASE_CURRENCY) {
            throw new \DomainException('Only MXN envelopes are fed from the free amount.');
        }

        $amount = max(0, min($requestedCents, $freeCents));
        if ($amount > 0) {
            EnvelopeEntry::create([
                'ledger_id' => $envelope->ledger_id,
                'envelope_id' => $envelope->id,
                'amount_cents' => $amount,
                'entry_on' => $on,
                'reason' => 'reserve',
            ]);
        }

        return $amount;
    }
}
