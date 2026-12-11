<?php

namespace App\Services\Rules;

use App\Enums\EnvelopeType;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;

final class EnvelopeService
{
    /**
     * RN-12: only what is free can be set aside. Returns the amount actually reserved.
     */
    public function reserveFromFree(Envelope $envelope, int $requestedCents, int $freeCents, string $on): int
    {
        if ($envelope->type === EnvelopeType::CardPayment) {
            throw new \DomainException('Card envelopes are fed by card purchases, not by hand.');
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
