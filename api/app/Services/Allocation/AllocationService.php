<?php

namespace App\Services\Allocation;

use App\Enums\AccountType;
use App\Enums\AllocationDestination;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\AllocationRule;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Audit\AuditLogger;
use App\Services\FreeMoney\FreeMoney;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Ledgers\CategoryService;
use App\Services\Rules\EnvelopeService;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Gives every peso of the pay a destination, in two layers (APA-04, RN-14): first what is already
 * committed until the next pay and then the rest, split with the rules. It happens once per cycle.
 */
final class AllocationService
{
    /** Below this the rounding of the shares would weigh more than the money. */
    private const MIN_REST_CENTS = 1000;

    public function __construct(
        private readonly AllocationRulebook $_rules,
        private readonly FreeMoneyCalculator $_free,
        private readonly EnvelopeService $_envelopes,
        private readonly CategoryService $_categories,
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
        private readonly AuditLogger $_audit,
    ) {}

    /**
     * What the current pay can be used for, or what it was used for once it was allocated.
     *
     * @return array<string, mixed>|null null before the first deposit
     */
    public function board(Ledger $ledger, FreeMoney $free): ?array
    {
        $cycle = $this->cycle($free);
        if ($cycle === null) {
            return null;
        }
        if ($cycle->allocated_at !== null) {
            return ['allocated' => true, ...$cycle->allocation];
        }

        return ['allocated' => false, ...$this->plan($cycle, $free, $this->_rules->current($ledger))];
    }

    /**
     * @param  int  $restCents  what the person saw; if something moved since then, they look again
     */
    public function confirm(Ledger $ledger, int $restCents, CarbonImmutable $today, string $clientUuid): Cycle
    {
        return DB::transaction(function () use ($ledger, $restCents, $today, $clientUuid): Cycle {
            // One at a time: two taps, or the phone and the PC, allocate the same pay once.
            Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereKey($ledger->id)->lockForUpdate()->first(['id']);
            $free = $this->_free->calculate($ledger, $today);
            $cycle = $this->cycle($free) ?? throw new \DomainException('There is no pay to allocate yet.');
            if ($cycle->allocated_at !== null) {
                return $cycle;
            }

            $rule = $this->_rules->current($ledger);
            $plan = $this->plan($cycle, $free, $rule);
            if ($plan['rest_cents'] === null) {
                throw new \DomainException('There is no exchange rate for that currency on that date.');
            }
            if ($plan['rest_cents'] !== $restCents) {
                throw new \DomainException('The figures changed since that allocation was shown.');
            }

            $plan['lines'] = array_map(
                fn (array $line): array => [...$line, ...$this->apply($rule, $cycle, $line, $today->toDateString(), $clientUuid)],
                $plan['lines'],
            );
            $cycle->forceFill(['allocated_at' => now(), 'allocation' => $plan])->save();
            $this->_audit->record($cycle, 'allocated', ['rest_cents' => $restCents]);

            return $cycle;
        });
    }

    /**
     * @return array{pay_cents: int, due_payments_cents: int, card_reserve_cents: int, essential_pending_cents: int, leftover_cents: int, rest_cents: int|null, lines: list<array{to: string, bp: int, cents: int}>}
     */
    private function plan(Cycle $cycle, FreeMoney $free, AllocationRule $rule): array
    {
        $pay = $this->payCents($cycle);
        // What was left of the week before is already free; it is not shared out again.
        $leftover = max($cycle->opening_free_cents ?? 0, 0);
        $committed = $free->duePaymentsCents + $free->cardReserveCents + $free->essentialPendingCents;
        $rest = $free->isStale() ? null : $this->rest($pay - $committed, $free->freeCents - $leftover);

        return [
            'pay_cents' => $pay,
            'due_payments_cents' => $free->duePaymentsCents,
            'card_reserve_cents' => $free->cardReserveCents,
            'essential_pending_cents' => $free->essentialPendingCents,
            'leftover_cents' => $leftover,
            'rest_cents' => $rest,
            'lines' => $this->split($rule, $rest ?? 0),
        ];
    }

    private function rest(int $leftOfPay, int $leftOfFree): int
    {
        $rest = min($leftOfPay, $leftOfFree);

        return $rest < self::MIN_REST_CENTS ? 0 : $rest;
    }

    /** @return list<array{to: string, bp: int, cents: int}> */
    private function split(AllocationRule $rule, int $rest): array
    {
        $shared = array_values(array_filter(AllocationDestination::cases(), fn (AllocationDestination $to): bool => $rule->share($to) > 0));
        $shares = array_map(fn (AllocationDestination $to): int => $rule->share($to), $shared);
        $parts = Money::splitByBasisPoints($rest, $shares);

        return array_map(fn (int $i): array => ['to' => $shared[$i]->value, 'bp' => $shares[$i], 'cents' => $parts[$i]], array_keys($shared));
    }

    /**
     * @param  array{to: string, bp: int, cents: int}  $line
     * @return array<string, int> where it went
     */
    private function apply(AllocationRule $rule, Cycle $cycle, array $line, string $on, string $clientUuid): array
    {
        $cents = $line['cents'];
        $to = AllocationDestination::from($line['to']);
        if ($cents === 0 || $to === AllocationDestination::KeepFree) {
            return [];
        }

        return match ($to) {
            AllocationDestination::DebtExtra => $this->setAside($rule, EnvelopeType::DebtExtra, $cents, $on),
            AllocationDestination::Charity => $this->setAside($rule, EnvelopeType::Charity, $cents, $on),
            AllocationDestination::WeeklyCap => ['category_id' => $this->_categories->update($this->_rules->capCategoryOrNew($rule), ['weekly_cap_cents' => $cents])->id],
            AllocationDestination::ReserveTransfer => $this->toReserve($rule, $cycle, $cents, $on, $clientUuid),
        };
    }

    /** @return array{envelope_id: int} */
    private function setAside(AllocationRule $rule, EnvelopeType $type, int $cents, string $on): array
    {
        $envelope = $this->_rules->envelope($rule->ledger_id, $type);
        $this->_envelopes->reserveFromFree($envelope, $cents, $cents, $on);

        return ['envelope_id' => $envelope->id];
    }

    /**
     * Without an account for the reserve the money has nowhere to go: it stays free and the app says so.
     *
     * @return array<string, int>
     */
    private function toReserve(AllocationRule $rule, Cycle $cycle, int $cents, string $on, string $clientUuid): array
    {
        $reserve = $this->_rules->reserveAccount($rule);
        if ($reserve === null) {
            return [];
        }
        $from = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($this->payPosting($cycle)->account_id);
        $transfer = $this->_transactions->record($this->_composer->transfer($from, $reserve, $cents, $on, $clientUuid));

        return ['account_id' => $reserve->id, 'transaction_id' => $transfer->id];
    }

    private function cycle(FreeMoney $free): ?Cycle
    {
        return $free->cycle->cycleId === null ? null : Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->find($free->cycle->cycleId);
    }

    private function payCents(Cycle $cycle): int
    {
        return $this->payPosting($cycle)->amount_mxn_cents;
    }

    /** What arrived in the account of the pay; its deductions went to debts and never arrived (RN-06). */
    private function payPosting(Cycle $cycle): Posting
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('transaction_id', $cycle->pay_transaction_id)
            ->whereIn('account_id', Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')
                ->where('ledger_id', $cycle->ledger_id)->whereIn('type', AccountType::assets()))
            ->firstOrFail();
    }
}
