<?php

namespace App\Services\Cards;

use App\Enums\DebtType;
use App\Enums\ScheduledPaymentStatus;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\ScheduledPayment;

final class CardReserveCalculator
{
    public function __construct(
        private readonly CardEnvelopeBook $_book,
    ) {}

    /**
     * @return list<CardReserveLine>
     */
    public function forLedger(int $ledgerId, string $nextPayday, string $today): array
    {
        $cards = Debt::query()->withoutGlobalScopes()
            ->where('ledger_id', $ledgerId)->where('type', DebtType::CreditCard->value)
            ->get(['id', 'account_id', 'currency']);
        if ($cards->isEmpty()) {
            return [];
        }

        $debtIds = $cards->pluck('id')->all();
        $pending = ScheduledPayment::query()->withoutGlobalScopes()
            ->whereIn('debt_id', $debtIds)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereDate('due_on', '<=', $nextPayday)
            ->groupBy('debt_id')
            ->selectRaw('debt_id, SUM(amount_cents - paid_cents) AS cents')
            ->pluck('cents', 'debt_id');
        $lastCuts = CardStatement::query()->withoutGlobalScopes()
            ->whereIn('debt_id', $debtIds)
            ->whereDate('cut_on', '<=', $today)
            ->groupBy('debt_id')
            ->selectRaw('debt_id, MAX(cut_on) AS cut')
            ->pluck('cut', 'debt_id');
        $envelopes = Envelope::query()->withoutGlobalScopes()->whereIn('debt_id', $debtIds)->pluck('id', 'debt_id');
        $lots = $this->_book->lotsFor($envelopes->values()->map(fn ($id) => (int) $id)->all());

        $lines = [];
        foreach ($cards as $card) {
            $cut = isset($lastCuts[$card->id]) ? substr((string) $lastCuts[$card->id], 0, 10) : null;
            $envelopeId = $envelopes[$card->id] ?? null;
            $split = CardEnvelopeBook::split($envelopeId === null ? [] : $lots[(int) $envelopeId], $cut);
            $lines[] = new CardReserveLine(
                $card->id, $card->account_id, $card->currency,
                (int) ($pending[$card->id] ?? 0), $split['pre'], $split['post'], $cut,
            );
        }

        return $lines;
    }
}
