<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommandController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FloorController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public auth & health
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/health', [SyncController::class, 'health']);

    // Authenticated & Demo POS Routes
    Route::middleware(['api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/verify-pin', [AuthController::class, 'verifyManagerPin']);
        Route::get('/verticals', [AuthController::class, 'verticals']);

        // Dashboard (Owner's Control Room)
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // POS Terminal
        Route::get('/pos/catalog', [PosController::class, 'catalog']);
        Route::get('/pos/barcode/{barcode}', [PosController::class, 'findByBarcode']);
        Route::post('/pos/checkout', [PosController::class, 'checkout']);
        Route::get('/pos/sales', [PosController::class, 'sales']);
        Route::get('/pos/sales/{id}', [PosController::class, 'show']);
        Route::post('/pos/sales/{id}/refund', [PosController::class, 'refund']);

        // Inventory & Variant Matrix
        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
        Route::post('/products/{id}/variants/matrix', [ProductController::class, 'generateVariantMatrix']);
        Route::post('/products/{id}/adjust-stock', [ProductController::class, 'adjustStock']);
        Route::get('/inventory/movements', [ProductController::class, 'movements']);
        Route::get('/inventory/alerts', [ProductController::class, 'alerts']);

        // Floor Plan / Tables / Chairs / Counters
        Route::get('/floor/units', [FloorController::class, 'index']);
        Route::post('/floor/units', [FloorController::class, 'store']);
        Route::patch('/floor/units/{id}/status', [FloorController::class, 'updateStatus']);

        // Customers, Wallets, Loyalty & Credit Ledger (Khata)
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::put('/customers/{id}', [CustomerController::class, 'update']);
        Route::get('/customers/{id}/ledger', [CustomerController::class, 'ledger']);
        Route::post('/customers/{id}/ledger/payment', [CustomerController::class, 'recordPayment']);
        Route::post('/customers/{id}/wallet/topup', [CustomerController::class, 'topUpWallet']);

        // Expenses & Shifts
        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::get('/shifts/current', [ShiftController::class, 'current']);
        Route::post('/shifts/open', [ShiftController::class, 'open']);
        Route::post('/shifts/{id}/close', [ShiftController::class, 'close']);

        // Reports & Hash-Chained Audit Trail
        Route::get('/reports/summary', [ReportController::class, 'summary']);
        Route::get('/reports/audit-logs', [ReportController::class, 'auditLogs']);
        Route::post('/reports/audit-logs/verify', [ReportController::class, 'verifyAuditChain']);

        // MySQL (Client) <-> PostgreSQL (Central) Sync Center
        Route::get('/sync/status', [SyncController::class, 'status']);
        Route::get('/sync/outbox', [SyncController::class, 'outbox']);
        Route::get('/sync/batches', [SyncController::class, 'batches']);
        Route::get('/sync/conflicts', [SyncController::class, 'conflicts']);
        Route::post('/sync/push', [SyncController::class, 'push']);
        Route::post('/sync/pull', [SyncController::class, 'pull']);
        Route::post('/sync/run', [SyncController::class, 'runBidirectional']);

        // Zyra Command — Built-in Local Deterministic AI Assistant (English + Roman Urdu)
        Route::post('/command', [CommandController::class, 'execute']);
    });
});
