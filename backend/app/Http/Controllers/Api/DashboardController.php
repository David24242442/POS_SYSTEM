<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FloorUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\SyncOutbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $branch = Branch::first();
        $branchId = $branch?->id ?? 1;

        $todaySales = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereDate('created_at', today());

        $todayRevenue = (float) (clone $todaySales)->sum('total_amount');
        $todayOrders = (clone $todaySales)->count();
        $todayExpenses = (float) Expense::where('branch_id', $branchId)
            ->whereDate('incurred_on', today())
            ->sum('amount');

        $lowStockItems = Product::where('branch_id', $branchId)
            ->where('is_service', false)
            ->whereColumn('stock_qty', '<=', 'reorder_level')
            ->orderBy('stock_qty')
            ->limit(6)
            ->get(['id', 'sku', 'name', 'stock_qty', 'reorder_level', 'unit']);

        $expiringItems = Product::where('branch_id', $branchId)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30))
            ->orderBy('expiry_date')
            ->limit(6)
            ->get(['id', 'sku', 'name', 'batch_number', 'expiry_date', 'stock_qty']);

        $recentSales = Sale::with(['customer:id,name', 'items'])
            ->where('branch_id', $branchId)
            ->latest()
            ->limit(8)
            ->get();

        // Last 7 days revenue trend from MySQL client
        $trend = Sale::on('mysql_client')
            ->select(
                DB::raw('DATE(created_at) as day'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('COUNT(*) as orders')
            )
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $openShift = Shift::where('branch_id', $branchId)->where('status', 'open')->latest()->first();

        return response()->json([
            'branch' => $branch,
            'kpis' => [
                'today_revenue' => round($todayRevenue, 2),
                'today_orders' => $todayOrders,
                'average_ticket' => $todayOrders > 0 ? round($todayRevenue / $todayOrders, 2) : 0,
                'today_expenses' => round($todayExpenses, 2),
                'net_cashflow' => round($todayRevenue - $todayExpenses, 2),
                'cash_drawer_expected' => (float) ($openShift?->expected_cash ?? 0),
                'total_receivables' => (float) Customer::where('branch_id', $branchId)->sum('credit_balance'),
                'active_floor_units' => FloorUnit::where('branch_id', $branchId)->where('status', 'occupied')->count(),
                'low_stock_count' => $lowStockItems->count(),
                'expiring_count' => $expiringItems->count(),
            ],
            'sync' => [
                'client_db' => 'MySQL 8 (mysql_client)',
                'central_db' => 'PostgreSQL 16 (pgsql_central)',
                'pending_outbox' => SyncOutbox::where('status', 'pending')->count(),
                'failed_outbox' => SyncOutbox::where('status', 'failed')->count(),
                'synced_total' => SyncOutbox::where('status', 'synced')->count(),
                'last_synced_at' => SyncOutbox::where('status', 'synced')->max('synced_at'),
            ],
            'low_stock_items' => $lowStockItems,
            'expiring_items' => $expiringItems,
            'recent_sales' => $recentSales,
            'revenue_trend' => $trend,
        ]);
    }
}
