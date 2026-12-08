<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Services\AuditChainService;
use App\Services\SimplePdfGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private readonly AuditChainService $auditChain,
        private readonly SimplePdfGenerator $pdf
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $branch = Branch::first();
        $branchId = $branch?->id ?? 1;
        $from = $request->query('from');
        $to = $request->query('to');

        $salesQuery = Sale::where('branch_id', $branchId)->where('status', 'completed');
        if ($from) {
            $salesQuery->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $salesQuery->whereDate('created_at', '<=', $to);
        }

        $grossSales = (float) (clone $salesQuery)->sum('total_amount');
        $totalTax = (float) (clone $salesQuery)->sum('tax_amount');
        $totalDiscounts = (float) (clone $salesQuery)->sum('discount_amount');
        $orderCount = (clone $salesQuery)->count();

        $cogsQuery = SaleItem::on('mysql_client')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.branch_id', $branchId)
            ->where('sales.status', 'completed');
        if ($from) {
            $cogsQuery->whereDate('sales.created_at', '>=', $from);
        }
        if ($to) {
            $cogsQuery->whereDate('sales.created_at', '<=', $to);
        }
        $cogs = (float) $cogsQuery->sum(DB::raw('sale_items.cost_price * sale_items.quantity'));

        $expenseQuery = Expense::where('branch_id', $branchId);
        if ($from) {
            $expenseQuery->whereDate('incurred_on', '>=', $from);
        }
        if ($to) {
            $expenseQuery->whereDate('incurred_on', '<=', $to);
        }
        $expenses = (float) $expenseQuery->sum('amount');

        // SimplePOS-style period snapshots (day / week / month)
        $todaySales = (float) Sale::where('branch_id', $branchId)->where('status', 'completed')->whereDate('created_at', today())->sum('total_amount');
        $weekSales = (float) Sale::where('branch_id', $branchId)->where('status', 'completed')->where('created_at', '>=', now()->startOfWeek())->sum('total_amount');
        $monthSales = (float) Sale::where('branch_id', $branchId)->where('status', 'completed')->where('created_at', '>=', now()->startOfMonth())->sum('total_amount');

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

        $topCustomers = Customer::where('branch_id', $branchId)
            ->orderByDesc('total_spent')
            ->limit(6)
            ->get(['id', 'name', 'phone', 'membership_tier', 'total_spent', 'visits_count']);

        return response()->json([
            'filter' => ['from' => $from, 'to' => $to],
            'periods' => [
                'today' => round($todaySales, 2),
                'week' => round($weekSales, 2),
                'month' => round($monthSales, 2),
            ],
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
            'top_customers' => $topCustomers,
        ]);
    }

    /**
     * Downloadable Sales Report PDF by date range (inspired by WorkTeam01/SimplePOS rptventas.php).
     */
    public function salesPdf(Request $request): Response
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to = $request->query('to', now()->format('Y-m-d'));

        $sales = Sale::with('customer:id,name')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->orderByDesc('created_at')
            ->get();

        $total = (float) $sales->where('status', 'completed')->sum('total_amount');
        $lines = [
            "Date Range : {$from} to {$to}",
            'Invoices   : ' . $sales->count() . '   |   Completed Total: $' . number_format($total, 2),
            str_repeat('-', 84),
            sprintf('%-20s %-16s %-18s %-10s %12s', 'INVOICE', 'DATE', 'CUSTOMER', 'METHOD', 'TOTAL ($)'),
            str_repeat('-', 84),
        ];

        foreach ($sales as $s) {
            $lines[] = sprintf(
                '%-20s %-16s %-18s %-10s %12.2f',
                $s->invoice_no,
                $s->created_at?->format('Y-m-d H:i') ?? '',
                mb_substr($s->customer?->name ?? 'Walk-in', 0, 18),
                strtoupper($s->primary_payment_method),
                (float) $s->total_amount
            );
        }

        $binary = $this->pdf->renderReport('ZYRA POS - SALES REPORT (PDF)', "Range: {$from} to {$to}", $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="zyra-sales-' . $from . '-to-' . $to . '.pdf"',
        ]);
    }

    /**
     * Downloadable Inventory & Low-Stock Valuation PDF (inspired by WorkTeam01/SimplePOS rptarticulos.php).
     */
    public function inventoryPdf(): Response
    {
        $products = Product::with('category:id,name')->orderBy('name')->get();
        $totalValue = (float) $products->sum(fn ($p) => (float) $p->cost_price * $p->stock_qty);
        $lowCount = $products->filter(fn ($p) => $p->stock_qty <= $p->reorder_level)->count();

        $lines = [
            'Generated : ' . now()->format('Y-m-d H:i'),
            "SKUs: {$products->count()}   |   Low-Stock Alerts: {$lowCount}   |   Cost Valuation: $" . number_format($totalValue, 2),
            str_repeat('-', 86),
            sprintf('%-14s %-30s %7s %7s %10s %12s', 'SKU', 'PRODUCT', 'STOCK', 'MIN', 'PRICE ($)', 'STATUS'),
            str_repeat('-', 86),
        ];

        foreach ($products as $p) {
            $status = $p->stock_qty <= $p->reorder_level ? 'LOW STOCK' : 'OK';
            $lines[] = sprintf(
                '%-14s %-30s %7d %7d %10.2f %12s',
                mb_substr($p->sku, 0, 14),
                mb_substr($p->name, 0, 30),
                $p->stock_qty,
                $p->reorder_level,
                (float) $p->selling_price,
                $status
            );
        }

        $binary = $this->pdf->renderReport('ZYRA POS - INVENTORY VALUATION REPORT', 'Snapshot ' . now()->format('Y-m-d'), $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="zyra-inventory-' . now()->format('Ymd') . '.pdf"',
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
