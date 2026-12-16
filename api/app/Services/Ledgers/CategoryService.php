<?php

namespace App\Services\Ledgers;

use App\Enums\CategoryKind;
use App\Models\Category;
use App\Models\EssentialBudget;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Support\Facades\DB;

/**
 * Categories with their weekly cap and, when they are essential, the weekly budget that the free
 * amount sets aside (RN-02, RN-11).
 */
final class CategoryService
{
    /**
     * @param  array{name: string, kind?: string, essential?: bool, one_off?: bool, passive?: bool, weekly_cap_cents?: int|null, weekly_budget_cents?: int|null}  $details
     */
    public function create(Ledger $ledger, array $details): Category
    {
        return DB::transaction(function () use ($ledger, $details): Category {
            $category = Category::create([
                'ledger_id' => $ledger->id,
                'kind' => CategoryKind::from($details['kind'] ?? CategoryKind::Expense->value),
                'name' => $details['name'],
                'essential' => $details['essential'] ?? false,
                'one_off' => $details['one_off'] ?? false,
                'passive' => $details['passive'] ?? false,
                'weekly_cap_cents' => $details['weekly_cap_cents'] ?? null,
            ]);
            $this->syncBudget($category, $details['weekly_budget_cents'] ?? null);

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $changes  only what changes
     */
    public function update(Category $category, array $changes): Category
    {
        if ($category->system_key !== null) {
            throw new \DomainException('The categories the app uses on its own do not change.');
        }

        return DB::transaction(function () use ($category, $changes): Category {
            $category->fill(array_intersect_key($changes, array_flip(['name', 'essential', 'one_off', 'passive', 'weekly_cap_cents'])));
            if (array_key_exists('archived', $changes)) {
                $category->archived_at = $changes['archived'] ? now() : null;
            }
            $category->save();

            if (! $category->essential || $category->archived_at !== null) {
                $this->syncBudget($category, null);
            } elseif (array_key_exists('weekly_budget_cents', $changes)) {
                $this->syncBudget($category, $changes['weekly_budget_cents']);
            }

            return $category;
        });
    }

    private function syncBudget(Category $category, ?int $weeklyCents): void
    {
        $budget = EssentialBudget::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()
            ->firstOrNew(['ledger_id' => $category->ledger_id, 'category_id' => $category->id]);
        if (! $category->essential || $weeklyCents === null || $weeklyCents === 0) {
            if ($budget->exists && ! $budget->trashed()) {
                $budget->delete();
            }

            return;
        }

        $budget->fill(['weekly_cents' => $weeklyCents]);
        $budget->setAttribute('deleted_at', null);
        $budget->save();
    }
}
