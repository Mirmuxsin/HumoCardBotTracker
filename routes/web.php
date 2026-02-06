<?php

use App\Http\Controllers\FinanceController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Dashboard
Route::get('/', [FinanceController::class, 'dashboard'])->name('dashboard');

// Categories
Route::get('/categories', [FinanceController::class, 'categories'])->name('categories');
Route::post('/categories', [FinanceController::class, 'storeCategory'])->name('categories.store');
Route::put('/categories/{category}', [FinanceController::class, 'updateCategory'])->name('categories.update');
Route::delete('/categories/{category}', [FinanceController::class, 'deleteCategory'])->name('categories.delete');

// Terminals
Route::get('/terminals', [FinanceController::class, 'terminals'])->name('terminals');
Route::post('/terminals', [FinanceController::class, 'storeTerminal'])->name('terminals.store');
Route::put('/terminals/{terminal}', [FinanceController::class, 'updateTerminal'])->name('terminals.update');
Route::delete('/terminals/{terminal}', [FinanceController::class, 'deleteTerminal'])->name('terminals.delete');

// Transactions
Route::get('/transactions', [FinanceController::class, 'transactions'])->name('transactions');
Route::put('/transactions/{transaction}', [FinanceController::class, 'updateTransaction'])->name('transactions.update');

// OpenAI Stats
Route::get('/openai-stats', [FinanceController::class, 'openaiStats'])->name('openai.stats');

// API endpoint for JSON data
Route::get('/api/stats', [FinanceController::class, 'apiStats'])->name('api.stats');

// Telegram webhook
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);
