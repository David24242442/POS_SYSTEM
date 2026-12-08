<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Services\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private readonly AuditChainService $auditChain
    ) {}

    public function summary(): JsonResponse
    {
        $branch = Branch::first();
        $branchId = $branch?->id ?? 1;

        $completedSales = Sale::where('branch_id', $branchId)->where('status', 'completed');
        $grossSales = (float) (clone $completedSales)->sum('total_amount');
        $totalTax = (float) (clone $completedSales)->sum('tax_amount');
        $totalDiscounts = (float) (clone $completedSales)->sum('discount_amount');
        $orderCount = (clone $completedSales)->count();

        $cogs = (float) SaleItem::on('mysql_client')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.branch_id', $branchId)
            ->where('sales.status', 'completed')
            ->sum(DB::raw('sale_items.cost_price * sale_items.quantity'));

        $expenses = (float) Expense::where('branch_id', $branchId)->sum('amount');

        $paymentBreakdown = SalePayment::on('mysql_client')
            ->select('method', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as transactions'))
            ->groupBy('method')
            ->get();

        $topProducts = SaleItem::on('mysql_client')
            ->select('product_name', 'sku', DB::raw('SUM(quantity) as units_sold'), DB::raw('SUM(line_total) as revenue'))
            ->groupBy('product_name', 'sku')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        return response()->json([
            'summary' => [
                'gross_sales' => round($grossSales, 2),
                'cogs' => round($cogs, 2),
                'gross_profit' => round($grossSales - $cogs, 2),
                'expenses' => round($expenses, 2),
                'net_profit' => round($grossSales - $cogs - $expenses, 2),
                'total_tax' => round($totalTax, 2),
                'total_discounts' => round($totalDiscounts, 2),
                'order_count' => $orderCount,
                'margin_percent' => $grossSales > 0 ? round((($grossSales - $cogs) / $grossSales) * 100, 1) : 0,
            ],
            'payment_breakdown' => $paymentBreakdown,
            'top_products' => $topProducts,
        ]);
    }

    public function auditLogs(): JsonResponse
    {
        return response()->json([
            'logs' => AuditLog::latest()->limit(60)->get(),
        ]);
    }

    public function verifyAuditChain(): JsonResponse
    {
        $branch = Branch::first();

        return response()->json(
            $this->auditChain->verifyBranchChain($branch?->id ?? 1)
        );
    }
}
