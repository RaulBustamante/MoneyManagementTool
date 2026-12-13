<?php

namespace App\Services\Rules;

use App\Enums\EnvelopeType;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

final class EnvelopeService
{
    /**
     * RN-12: only what is free can be set aside. Returns the amount actually reserved.
     * The free amount is in MXN, so only MXN envelopes are fed this way.
     */
    public function reserveFromFree(Envelope $envelope, int $requestedCents, int $freeCents, string $on): int
    {
        if (! $envelope->type->isManual()) {
            throw new \DomainException('Card and tax envelopes are fed by their own transactions, not by hand.');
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

    /**
     * Puts money back into the free amount, at most what the envelope holds. Returns what was released.
     */
    public function release(Envelope $envelope, int $requestedCents, string $on): int
    {
        if (! $envelope->type->isManual()) {
            throw new \DomainException('Card and tax envelopes are emptied by their own payments.');
        }

        $amount = max(0, min($requestedCents, $this->balance($envelope)));
        if ($amount > 0) {
            EnvelopeEntry::create([
                'ledger_id' => $envelope->ledger_id,
                'envelope_id' => $envelope->id,
                'amount_cents' => -$amount,
                'entry_on' => $on,
                'reason' => 'release',
            ]);
        }

        return $amount;
    }

    /**
     * Closing an envelope gives back to the free amount whatever it held.
     *
     * @param  array<string, mixed>  $changes
     */
    public function update(Envelope $envelope, array $changes, string $on): Envelope
    {
        if (! $envelope->type->isManual()) {
            throw new \DomainException('Card and tax envelopes are fed by their own transactions, not by hand.');
        }

        return DB::transaction(function () use ($envelope, $changes, $on): Envelope {
            $envelope->fill(array_intersect_key($changes, array_flip(['name', 'target_cents', 'target_on'])));
            if ($changes['archived'] ?? false) {
                if ($envelope->type === EnvelopeType::DebtExtra) {
                    throw new \DomainException('The envelope for extra debt payments stays.');
                }
                $this->release($envelope, $this->balance($envelope), $on);
                $envelope->archived_at = now();
            }
            $envelope->save();

            return $envelope;
        });
    }

    public function balance(Envelope $envelope): int
    {
        return (int) EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->where('envelope_id', $envelope->id)->sum('amount_cents');
    }
}
