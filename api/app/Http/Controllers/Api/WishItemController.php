<?php

namespace App\Http\Controllers\Api;

use App\Enums\WishDecision;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideWishItemRequest;
use App\Http\Requests\StoreWishItemRequest;
use App\Models\Ledger;
use App\Models\WishItem;
use App\Services\Wishes\WishListService;
use Illuminate\Http\JsonResponse;

final class WishItemController extends Controller
{
    public function __construct(
        private readonly WishListService $_wishes,
    ) {}

    /** What was already decided; what is pending travels with the overview. */
    public function index(Ledger $ledger): JsonResponse
    {
        return response()->json(['data' => $this->_wishes->decided($ledger)]);
    }

    public function store(StoreWishItemRequest $request, Ledger $ledger): JsonResponse
    {
        $item = $this->_wishes->add(
            $ledger, $request->string('description')->trim()->toString(), $request->integer('amount_cents'),
            $request->filled('category_id') ? $request->integer('category_id') : null,
        );

        return $this->created($item->id);
    }

    /** Buying is not decided here: it records the expense (ExpenseController). */
    public function decide(DecideWishItemRequest $request, Ledger $ledger, WishItem $wishItem): JsonResponse
    {
        if ($request->enum('decision', WishDecision::class) === WishDecision::Discarded) {
            return $this->saved($this->_wishes->discard($wishItem)->id);
        }

        $moved = $this->_wishes->setAside($ledger, $wishItem, $ledger->envelopes()->findOrFail($request->integer('envelope_id')), $request->today());

        return $this->saved($wishItem->id, ['moved_cents' => $moved]);
    }
}
