<?php

namespace App\Services\Wishes;

use App\Enums\WishDecision;
use App\Models\Envelope;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Models\WishItem;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Rules\EnvelopeService;
use App\Services\Transactions\ExpenseData;
use App\Services\Transactions\ExpenseService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The pause before buying something that was not planned (ALC-02) and what came out of it (ALC-03).
 */
final class WishListService
{
    private const THINK_HOURS = 24;

    private const MAX_PENDING = 50;

    private const MAX_DECIDED = 50;

    public function __construct(
        private readonly ExpenseService $_expenses,
        private readonly EnvelopeService $_envelopes,
        private readonly FreeMoneyCalculator $_free,
    ) {}

    public function add(Ledger $ledger, string $description, int $cents, ?int $categoryId): WishItem
    {
        return WishItem::create([
            'ledger_id' => $ledger->id, 'description' => $description, 'amount_cents' => $cents, 'category_id' => $categoryId,
            'decide_after' => now()->addHours(self::THINK_HOURS),
        ]);
    }

    /** Buying it records the expense, and both things happen or none does. */
    public function buy(Ledger $ledger, WishItem $item, ExpenseData $expense, CarbonImmutable $today, ?Envelope $envelope = null): Transaction
    {
        return DB::transaction(function () use ($ledger, $item, $expense, $today, $envelope): Transaction {
            $recorded = $this->_expenses->record($ledger, $expense, $today, envelope: $envelope);
            if ($recorded->wasRecentlyCreated) { // a retry finds it already decided
                $this->decide($item, WishDecision::Bought);
            }

            return $recorded;
        });
    }

    public function discard(WishItem $item): WishItem
    {
        return $item->decision === WishDecision::Discarded ? $item : $this->decide($item, WishDecision::Discarded);
    }

    /** @return int what was set aside, at most what is free (RN-12) */
    public function setAside(Ledger $ledger, WishItem $item, Envelope $envelope, CarbonImmutable $today): int
    {
        return DB::transaction(function () use ($ledger, $item, $envelope, $today): int {
            $this->decide($item, WishDecision::SetAside);
            $free = $this->_free->calculate($ledger, $today)->freeCents;
            $moved = $this->_envelopes->reserveFromFree($envelope, $item->amount_cents, $free, $today->toDateString());
            if ($moved === 0) {
                throw new \DomainException('There is nothing free to set aside.');
            }

            return $moved;
        });
    }

    /** @return list<array<string, mixed>> what is still being thought about, the oldest first */
    public function pending(Ledger $ledger): array
    {
        return WishItem::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->pending()
            ->where('ledger_id', $ledger->id)->orderBy('decide_after')->orderBy('id')->limit(self::MAX_PENDING)->get()
            ->map(fn (WishItem $item): array => $this->present($item))->values()->all();
    }

    /** @return list<array<string, mixed>> what was decided, the latest first */
    public function decided(Ledger $ledger): array
    {
        return WishItem::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereNotNull('decided_at')
            ->where('ledger_id', $ledger->id)->orderByDesc('decided_at')->orderByDesc('id')->limit(self::MAX_DECIDED)->get()
            ->map(fn (WishItem $item): array => $this->present($item))->values()->all();
    }

    private function decide(WishItem $item, WishDecision $decision): WishItem
    {
        if ($item->decided_at !== null) {
            throw new \DomainException('That purchase was already decided.');
        }
        $item->update(['decision' => $decision, 'decided_at' => now()]);

        return $item;
    }

    /** @return array<string, mixed> */
    private function present(WishItem $item): array
    {
        return [
            'id' => $item->id,
            'description' => $item->description,
            'amount_cents' => $item->amount_cents,
            'currency' => $item->currency,
            'category_id' => $item->category_id,
            'decide_after' => $item->decide_after?->toIso8601String(),
            'decision' => $item->decision?->value,
            'decided_at' => $item->decided_at?->toIso8601String(),
        ];
    }
}
