<?php

use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClosingController;
use App\Http\Controllers\Api\CommandController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FloorController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\PettyCashController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\SmsBroadcastController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StocktakeController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\TransferController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::get('/health', [SyncController::class, 'health']);

    Route::middleware(['api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::post('/auth/verify-pin', [AuthController::class, 'verifyManagerPin']);
        Route::get('/verticals', [AuthController::class, 'verticals']);

        // Manager Approval Queue (gates ALL MySQL Client -> PostgreSQL Central syncs)
        Route::get('/approvals', [ApprovalController::class, 'index']);
        Route::get('/approvals/{id}', [ApprovalController::class, 'show']);
        Route::post('/approvals/inventory/{productId}/submit', [ApprovalController::class, 'submitInventory']);
        Route::post('/approvals/{id}/approve', [ApprovalController::class, 'approve']);
        Route::post('/approvals/{id}/reject', [ApprovalController::class, 'reject']);

        // Tills & Sales Period Closings (End of Day / Week / Month / Year)
        Route::get('/closings', [ClosingController::class, 'index']);
        Route::get('/closings/preview', [ClosingController::class, 'preview']);
        Route::post('/closings/submit', [ClosingController::class, 'submit']);

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // POS Terminal, Held Carts, ESC/POS Thermal & Invoice PDF
        Route::get('/pos/catalog', [PosController::class, 'catalog']);
        Route::get('/pos/barcode/{barcode}', [PosController::class, 'findByBarcode']);
        Route::post('/pos/checkout', [PosController::class, 'checkout']);
        Route::get('/pos/sales', [PosController::class, 'sales']);
        Route::get('/pos/sales/{id}', [PosController::class, 'show']);
        Route::get('/pos/sales/{id}/escpos', [PosController::class, 'escpos']);
        Route::get('/pos/sales/{id}/pdf', [PosController::class, 'pdf']);
        Route::post('/pos/sales/{id}/refund', [PosController::class, 'refund']);
        Route::get('/pos/held', [PosController::class, 'heldCarts']);
        Route::post('/pos/held', [PosController::class, 'holdCart']);
        Route::delete('/pos/held/{id}', [PosController::class, 'deleteHeldCart']);

        // Inventory & Variant Matrix
        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::post('/products/seed-10k', [ProductController::class, 'seedTenThousand']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
        Route::post('/products/{id}/variants/matrix', [ProductController::class, 'generateVariantMatrix']);
        Route::post('/products/{id}/adjust-stock', [ProductController::class, 'adjustStock']);
        Route::get('/inventory/movements', [ProductController::class, 'movements']);
        Route::get('/inventory/alerts', [ProductController::class, 'alerts']);

        // Suppliers & Purchase Orders (SimplePOS procurement)
        Route::get('/suppliers', [PurchaseController::class, 'suppliers']);
        Route::post('/suppliers', [PurchaseController::class, 'storeSupplier']);
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::post('/purchases', [PurchaseController::class, 'store']);
        Route::post('/purchases/{id}/receive', [PurchaseController::class, 'receive']);

        // Multi-Branch & Inter-Branch Stock Transfers (SimplePOS Sucursal + Traspaso)
        Route::get('/branches', [TransferController::class, 'branches']);
        Route::post('/branches', [TransferController::class, 'storeBranch']);
        Route::get('/transfers', [TransferController::class, 'index']);
        Route::post('/transfers', [TransferController::class, 'store']);
        Route::post('/transfers/{id}/receive', [TransferController::class, 'receive']);

        // Staff & Role-Based Access Control (RBAC)
        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::patch('/staff/{id}/permissions', [StaffController::class, 'updatePermissions']);

        // Store & Printer Settings (laravel-easy-pos settings)
        Route::get('/settings', [SettingController::class, 'index']);
        Route::put('/settings', [SettingController::class, 'update']);

        // Floor Plan
        Route::get('/floor/units', [FloorController::class, 'index']);
        Route::post('/floor/units', [FloorController::class, 'store']);
        Route::patch('/floor/units/{id}/status', [FloorController::class, 'updateStatus']);

        // Customers, Wallets & Khata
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

        // Reports, PDF Exports & Hash-Chained Audit Trail
        Route::get('/reports/summary', [ReportController::class, 'summary']);
        Route::get('/reports/pdf/sales', [ReportController::class, 'salesPdf']);
        Route::get('/reports/pdf/inventory', [ReportController::class, 'inventoryPdf']);
        Route::get('/reports/audit-logs', [ReportController::class, 'auditLogs']);
        Route::post('/reports/audit-logs/verify', [ReportController::class, 'verifyAuditChain']);

        // MySQL Client <-> PostgreSQL Central Sync Center
        Route::get('/sync/status', [SyncController::class, 'status']);
        Route::get('/sync/outbox', [SyncController::class, 'outbox']);
        Route::get('/sync/batches', [SyncController::class, 'batches']);
        Route::get('/sync/conflicts', [SyncController::class, 'conflicts']);
        Route::post('/sync/push', [SyncController::class, 'push']);
        Route::post('/sync/pull', [SyncController::class, 'pull']);
        Route::post('/sync/run', [SyncController::class, 'runBidirectional']);

        // Stocktake (Zone/Round SQA) & Bulk CSV/Excel Import
        Route::get('/stocktake/rounds', [StocktakeController::class, 'index']);
        Route::post('/stocktake/rounds', [StocktakeController::class, 'storeRound']);
        Route::post('/stocktake/rounds/{id}/entries', [StocktakeController::class, 'addEntry']);
        Route::post('/stocktake/rounds/{id}/submit', [StocktakeController::class, 'submitRound']);
        Route::post('/inventory/bulk-import', [StocktakeController::class, 'bulkImport']);

        // HR Payroll Engine (Salary, Bonuses, Overtime & Deductions)
        Route::get('/payroll', [PayrollController::class, 'index']);
        Route::post('/payroll', [PayrollController::class, 'store']);
        Route::patch('/payroll/{id}/pay', [PayrollController::class, 'markPaid']);

        // Petty Cash & Expense Categories
        Route::get('/petty-cash', [PettyCashController::class, 'index']);
        Route::post('/petty-cash', [PettyCashController::class, 'store']);
        Route::patch('/petty-cash/{id}/status', [PettyCashController::class, 'updateStatus']);

        // Customer SMS Broadcast Campaigns
        Route::get('/sms-broadcasts', [SmsBroadcastController::class, 'index']);
        Route::post('/sms-broadcasts', [SmsBroadcastController::class, 'send']);

        // Signature AI Command Assistant
        Route::post('/command', [CommandController::class, 'execute']);
    });
});
