<?php

use App\Http\Controllers\Api\FreeMoneyController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\RecordController;
use Illuminate\Support\Facades\Route;

// Session auth for the first-party PWA (Sanctum) and a confirmed second factor for any data (D-06).
Route::middleware(['auth:sanctum', 'two-factor.confirmed', 'throttle:api'])->group(function (): void {
    Route::get('/me', MeController::class);
    Route::get('/ledgers', [LedgerController::class, 'index']);
    Route::get('/ledgers/{ledger}/accounts', [LedgerController::class, 'accounts']);
    Route::get('/ledgers/{ledger}/free-money', FreeMoneyController::class);
    Route::get('/accounts/{account}', [RecordController::class, 'account']);
    Route::get('/scheduled-payments/{scheduledPayment}', [RecordController::class, 'scheduledPayment']);
    Route::get('/envelopes/{envelope}', [RecordController::class, 'envelope']);
});
