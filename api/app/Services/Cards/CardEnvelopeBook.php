<?php

namespace App\Services\Cards;

use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\Scopes\OwnedByAuthenticatedUser;

/**
 * Replays a card envelope oldest first (RN-02): deposits become lots dated on their entry;
 * each payment consumes the oldest lots, and a payment of a statement only consumes lots
 * dated on or before that statement's cut (consumes_through), because later purchases go
 * into the next statement. An envelope never goes below zero.
 */
final class CardEnvelopeBook
{
    /**
     * @param  list<int>  $envelopeIds
     * @return array<int, list<array{on: string, cents: int}>> remaining lots per envelope
     */
    public function lotsFor(array $envelopeIds): array
    {
        $lots = array_fill_keys($envelopeIds, []);
        if ($envelopeIds === []) {
            return $lots;
        }

        $entries = EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->whereIn('envelope_id', $envelopeIds)
            ->orderBy('entry_on')->orderBy('id')
            ->get(['envelope_id', 'amount_cents', 'entry_on', 'consumes_through']);

        foreach ($entries as $entry) {
            $id = (int) $entry->envelope_id;
            if ($entry->amount_cents >= 0) {
                $lots[$id][] = ['on' => $entry->entry_on->toDateString(), 'cents' => $entry->amount_cents];

                continue;
            }

            $lots[$id] = self::consume($lots[$id], -$entry->amount_cents, $entry->consumes_through?->toDateString());
        }

        return $lots;
    }

    /**
     * What a payment could consume: every lot, or only lots up to a statement cut.
     */
    public function available(Envelope $envelope, ?string $through = null): int
    {
        $total = 0;
        foreach ($this->lotsFor([$envelope->id])[$envelope->id] as $lot) {
            if ($through === null || $lot['on'] <= $through) {
                $total += $lot['cents'];
            }
        }

        return $total;
    }

    /**
     * @param  list<array{on: string, cents: int}>  $lots
     * @return array{pre: int, post: int} before and after the last statement cut
     */
    public static function split(array $lots, ?string $lastCut): array
    {
        $pre = 0;
        $post = 0;
        foreach ($lots as $lot) {
            if ($lastCut !== null && $lot['on'] <= $lastCut) {
                $pre += $lot['cents'];
            } else {
                $post += $lot['cents'];
            }
        }

        return ['pre' => $pre, 'post' => $post];
    }

    /**
     * @param  list<array{on: string, cents: int}>  $lots
     * @return list<array{on: string, cents: int}>
     */
    private static function consume(array $lots, int $need, ?string $through): array
    {
        foreach ($lots as $i => $lot) {
            if ($need === 0) {
                break;
            }
            if ($through !== null && $lot['on'] > $through) {
                continue;
            }
            $take = min($need, $lot['cents']);
            $lots[$i]['cents'] -= $take;
            $need -= $take;
        }

        return array_values(array_filter($lots, fn (array $lot) => $lot['cents'] > 0));
    }
}
