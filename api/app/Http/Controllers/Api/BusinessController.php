<?php

namespace App\Http\Controllers\Api;

use App\Enums\SystemCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBusinessExpenseRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\StoreTaxPaymentRequest;
use App\Models\Ledger;
use App\Services\Ledgers\LedgerDirectory;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;

/**
 * Sales, expenses with VAT and taxes of the business ledger (NEG-01, NEG-02).
 */
final class BusinessController extends Controller
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    public function sale(StoreSaleRequest $request, Ledger $ledger, LedgerDirectory $directory): JsonResponse
    {
        $sale = $this->_transactions->record($this->_composer->businessSale(
            $request->account(), $directory->systemCategory($ledger->id, SystemCategory::Sales),
            $request->integer('subtotal_cents'), $request->integer('vat_cents'), $request->day(),
            $request->string('client_uuid')->toString(),
            $request->integer('vat_withheld_cents'), $request->integer('income_tax_withheld_cents'), $request->input('note'),
        ));

        return $this->created($sale->id);
    }

    public function expense(StoreBusinessExpenseRequest $request, Ledger $ledger): JsonResponse
    {
        $expense = $this->_transactions->record($this->_composer->businessExpense(
            $request->account(), $request->category(), $request->integer('subtotal_cents'), $request->integer('vat_cents'), $request->day(),
            $request->input('note'), $request->string('client_uuid')->toString(), $request->payment(),
        ));

        return $this->created($expense->id);
    }

    public function taxes(StoreTaxPaymentRequest $request, Ledger $ledger): JsonResponse
    {
        $payment = $this->_transactions->record($this->_composer->taxPayment(
            $request->account(), $request->integer('vat_cents'), $request->integer('income_tax_cents'), $request->day(),
            $request->string('client_uuid')->toString(),
        ));

        return $this->created($payment->id);
    }
}
