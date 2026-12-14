<?php

namespace App\Services\Allocation;

use App\Enums\AllocationDestination;
use App\Enums\CategoryKind;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\AllocationRule;
use App\Models\Category;
use App\Models\Envelope;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The rules in force and the account, category and envelopes they point to (RN-14, APA-05). Until the
 * person writes their own, the ones suggested for their level apply.
 */
final class AllocationRulebook
{
    private const CAP_NAME = 'Para ti';

    private const CHARITY_NAME = 'Caridad';

    public function current(Ledger $ledger): AllocationRule
    {
        return AllocationRule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->orderByDesc('id')->first()
            ?? new AllocationRule(['ledger_id' => $ledger->id, 'shares' => $this->suggested($ledger), 'reserve_account_id' => null, 'cap_category_id' => null]);
    }

    /** @param array<string, int> $shares basis points by destination, adding up to 10,000 */
    public function change(Ledger $ledger, array $shares, ?int $reserveAccountId, ?int $capCategoryId, CarbonImmutable $today): AllocationRule
    {
        return AllocationRule::create([
            'ledger_id' => $ledger->id, 'effective_on' => $today->toDateString(), 'shares' => $shares,
            'reserve_account_id' => $reserveAccountId, 'cap_category_id' => $capCategoryId,
        ]);
    }

    /** @return array<string, int> */
    public function suggested(Ledger $ledger): array
    {
        $byLevel = config('solvencia.allocation_by_level');

        return $byLevel[min(max((int) $ledger->level, 1), max(array_keys($byLevel)))];
    }

    /**
     * What the app shows and edits.
     *
     * @return array{shares: list<array{to: string, bp: int, suggested_bp: int}>, reserve_account_id: int|null, cap_category_id: int|null, is_suggested: bool}
     */
    public function toArray(Ledger $ledger): array
    {
        $rule = $this->current($ledger);
        $suggested = $this->suggested($ledger);

        return [
            'shares' => array_map(fn (AllocationDestination $to): array => [
                'to' => $to->value, 'bp' => $rule->share($to), 'suggested_bp' => $suggested[$to->value],
            ], AllocationDestination::cases()),
            'reserve_account_id' => $this->reserveAccount($rule)?->id,
            'cap_category_id' => $this->capCategory($rule)?->id,
            'is_suggested' => ! $rule->exists,
        ];
    }

    /** The reserve is a real account apart from the ones for living, not an envelope (RN-14). */
    public function reserveAccount(AllocationRule $rule): ?Account
    {
        $accounts = $this->reserveAccounts($rule->ledger_id)->orderBy('id')->get();

        return $accounts->firstWhere('id', $rule->reserve_account_id) ?? $accounts->first();
    }

    /** @return Builder<Account> */
    public function reserveAccounts(int $ledgerId): Builder
    {
        return Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNull('system_key')->whereNull('archived_at')
            ->where('liquid', true)->where('for_living', false)->where('currency', Money::BASE_CURRENCY);
    }

    public function capCategory(AllocationRule $rule): ?Category
    {
        $categories = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $rule->ledger_id)->whereNull('system_key')->whereNull('archived_at')
            ->where('kind', CategoryKind::Expense->value)->orderBy('id')->get();

        // Names are encrypted, so they are compared here and not in the query (D-07).
        return $categories->firstWhere('id', $rule->cap_category_id)
            ?? $categories->first(fn (Category $category): bool => mb_strtolower(trim($category->name)) === mb_strtolower(self::CAP_NAME));
    }

    public function capCategoryOrNew(AllocationRule $rule): Category
    {
        return $this->capCategory($rule) ?? Category::create(['ledger_id' => $rule->ledger_id, 'kind' => CategoryKind::Expense, 'name' => self::CAP_NAME]);
    }

    public function envelope(int $ledgerId, EnvelopeType $type): Envelope
    {
        return Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->where('type', $type->value)->where('currency', Money::BASE_CURRENCY)->whereNull('archived_at')
            ->orderBy('id')->first()
            ?? Envelope::create(['ledger_id' => $ledgerId, 'type' => $type, 'name' => $type === EnvelopeType::Charity ? self::CHARITY_NAME : 'Abono extra a deuda']);
    }
}
