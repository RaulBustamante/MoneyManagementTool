<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AllocationController;
use App\Http\Controllers\Api\BenefitController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\CardStatementController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CycleCloseController;
use App\Http\Controllers\Api\DebtController;
use App\Http\Controllers\Api\DebtPaymentController;
use App\Http\Controllers\Api\DebtReviewController;
use App\Http\Controllers\Api\EnvelopeController;
use App\Http\Controllers\Api\ExampleDataController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FreeMoneyController;
use App\Http\Controllers\Api\FxRateController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\IncomeController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\NoticeController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\OwnerTransferController;
use App\Http\Controllers\Api\PaidOffDebtController;
use App\Http\Controllers\Api\PayController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\RecordController;
use App\Http\Controllers\Api\ScheduledPaymentController;
use App\Http\Controllers\Api\StatementController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\WealthController;
use App\Http\Controllers\Api\WealthGoalController;
use App\Http\Controllers\Api\WishItemController;
use Illuminate\Support\Facades\Route;

// Session auth for the first-party PWA (Sanctum), plus the second factor when it is required (D-06).
Route::middleware(['auth:sanctum', 'two-factor.confirmed', 'throttle:api'])->group(function (): void {
    Route::get('/me', MeController::class);
    Route::get('/ledgers', [LedgerController::class, 'index']);
    Route::get('/ledgers/{ledger}/accounts', [LedgerController::class, 'accounts']);
    Route::get('/ledgers/{ledger}/free-money', FreeMoneyController::class);
    Route::get('/accounts/{account}', [RecordController::class, 'account']);
    Route::get('/scheduled-payments/{scheduledPayment}', [RecordController::class, 'scheduledPayment']);
    Route::get('/envelopes/{envelope}', [RecordController::class, 'envelope']);
    Route::post('/fx-rates', [FxRateController::class, 'store']);

    Route::get('/notices', [NoticeController::class, 'show']);
    Route::patch('/notices', [NoticeController::class, 'update']);
    Route::post('/notices/sample', [NoticeController::class, 'sample'])->middleware('throttle:6,1,notices');
    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy']);
    Route::post('/example-data', [ExampleDataController::class, 'store'])->middleware('throttle:6,1,example-data');
    Route::delete('/example-data', [ExampleDataController::class, 'destroy'])->middleware('throttle:6,1,example-data');

    // Everything below belongs to one ledger: its owner is checked once here and scoped bindings make
    // sure every child id is part of that same ledger (NFR-05, TC-033).
    Route::prefix('/ledgers/{ledger}')->middleware(['can:update,ledger', 'replay-safe'])->scopeBindings()->group(function (): void {
        Route::get('/overview', OverviewController::class);
        Route::get('/statements', StatementController::class);
        Route::post('/imports/preview', [ImportController::class, 'preview'])->middleware('throttle:30,1,imports');
        Route::post('/imports', [ImportController::class, 'store'])->middleware('throttle:30,1,imports');
        Route::get('/paid-off-debts', PaidOffDebtController::class);
        Route::get('/clients', [ClientController::class, 'index']);
        Route::post('/clients', [ClientController::class, 'store']);
        Route::patch('/clients/{client}', [ClientController::class, 'update']);
        Route::get('/wealth', [WealthController::class, 'index']);
        Route::post('/accounts/{account}/value', [WealthController::class, 'revalue']);
        Route::post('/wealth-goals', [WealthGoalController::class, 'store']);
        Route::patch('/wealth-goals/{wealthGoal}', [WealthGoalController::class, 'update']);
        Route::post('/debts/{debt}/review', DebtReviewController::class);
        Route::patch('/', [LedgerController::class, 'update']);

        Route::post('/accounts', [AccountController::class, 'store']);
        Route::patch('/accounts/{account}', [AccountController::class, 'update']);
        Route::post('/accounts/{account}/reconcile', [AccountController::class, 'reconcile']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);

        Route::get('/transactions', [TransactionController::class, 'index']);
        Route::post('/transactions/{transaction}/void', [TransactionController::class, 'void']);
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::put('/expenses/{transaction}', [ExpenseController::class, 'update']);
        Route::post('/incomes', [IncomeController::class, 'store']);
        Route::post('/transfers', [TransferController::class, 'store']);

        Route::post('/debts', [DebtController::class, 'store']);
        Route::get('/debts/{debt}', [DebtController::class, 'show']);
        Route::patch('/debts/{debt}', [DebtController::class, 'update']);
        Route::post('/debts/{debt}/payments', [DebtPaymentController::class, 'store']);
        Route::post('/debts/{debt}/statements', [CardStatementController::class, 'store']);
        Route::put('/debts/{debt}/statements/{statement}', [CardStatementController::class, 'update']);

        Route::post('/scheduled-payments', [ScheduledPaymentController::class, 'store']);
        Route::patch('/scheduled-payments/{scheduledPayment}', [ScheduledPaymentController::class, 'update']);
        Route::delete('/scheduled-payments/{scheduledPayment}', [ScheduledPaymentController::class, 'destroy']);

        Route::post('/envelopes', [EnvelopeController::class, 'store']);
        Route::patch('/envelopes/{envelope}', [EnvelopeController::class, 'update']);
        Route::post('/envelopes/{envelope}/reserve', [EnvelopeController::class, 'reserve']);
        Route::post('/envelopes/{envelope}/release', [EnvelopeController::class, 'release']);

        Route::put('/pay-schedule', [PayController::class, 'configure']);
        Route::post('/pay-schedule/move', [PayController::class, 'move']);
        Route::post('/pay-deposits', [PayController::class, 'deposit']);

        Route::post('/allocations', [AllocationController::class, 'store']);
        Route::put('/allocation-rules', [AllocationController::class, 'rules']);

        Route::get('/cycle-closes', [CycleCloseController::class, 'index']);
        Route::get('/cycle-closes/pending', [CycleCloseController::class, 'pending']);
        Route::post('/cycle-closes', [CycleCloseController::class, 'store']);

        Route::get('/wish-items', [WishItemController::class, 'index']);
        Route::post('/wish-items', [WishItemController::class, 'store']);
        Route::post('/wish-items/{wishItem}/decide', [WishItemController::class, 'decide']);

        Route::post('/benefits', [BenefitController::class, 'store']);
        Route::post('/benefits/{benefit}/receive', [BenefitController::class, 'receive']);
        Route::delete('/benefits/{benefit}', [BenefitController::class, 'destroy']);

        Route::post('/sales', [BusinessController::class, 'sale']);
        Route::post('/business-expenses', [BusinessController::class, 'expense']);
        Route::post('/tax-payments', [BusinessController::class, 'taxes']);
        Route::post('/owner-draws', [OwnerTransferController::class, 'draw']);
        Route::post('/contributions', [OwnerTransferController::class, 'contribute']);
    });
});
