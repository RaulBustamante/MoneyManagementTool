<?php

namespace App\Services\Rules;

use App\Models\Category;

/**
 * RN-13: planned by default when the category is essential or the expense fits its weekly cap;
 * improvised otherwise. People can flip it with one tap.
 */
final class PlannedClassifier
{
    public function isPlanned(Category $category, int $amountMxnCents, ?int $capRemainingCents): bool
    {
        if ($category->essential) {
            return true;
        }

        return $capRemainingCents !== null && $amountMxnCents <= $capRemainingCents;
    }
}
