<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SyncOutbox;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Support\Str;

class CommandAssistantService
{
    public function __construct(
        private readonly AuditChainService $audit,
        private readonly SyncOutboxRecorder $outbox
    ) {}

    /**
     * Zyra Command — Local deterministic AI operator.
     * Supports English and Roman Urdu ("aaj ki sales dikhao", "kam stock", "khata", "sync status").
     * Zero external API keys; 100% local against MySQL client DB and audit-logged.
     */
    public function handle(string $input, int $branchId, ?int $userId = null, string $actorName = 'Owner'): array
    {
        $startedAt = microtime(true);
        $raw = trim($input);
        $normalized = Str::lower($raw);
        $branch = Branch::find($branchId);
        $currency = $branch?->currency ?? 'USD';

        // 1. Business Health / Overview
        if (preg_match('/(business\s*health|health|summary|overview|haalat|haal|report)/i', $normalized)) {
            $todaySales = (float) Sale::where('branch_id', $branchId)
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->sum('total_amount');
            $todayCount = Sale::where('branch_id', $branchId)
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->count();
            $todayExpenses = (float) Expense::where('branch_id', $branchId)
                ->whereDate('incurred_on', today())
                ->sum('amount');
            $lowStock = Product::where('branch_id', $branchId)
                ->where('is_service', false)
                ->whereColumn('stock_qty', '<=', 'reorder_level')
                ->count();
            $pendingSync = SyncOutbox::whereIn('status', ['pending', 'failed'])->count();

            $net = $todaySales - $todayExpenses;
            $reply = sprintf(
                "Business Health (%s): Today's sales are %s %.2f across %d invoices. Expenses: %s %.2f. Net cashflow: %s %.2f. Low-stock items: %d. Pending MySQL→PostgreSQL sync events: %d.",
                $branch?->name ?? 'Branch',
                $currency,
                $todaySales,
                $todayCount,
                $currency,
                $todayExpenses,
                $currency,
                $net,
                $lowStock,
                $pendingSync
            );

            return $this->response('business_health', $reply, [
                'today_sales' => $todaySales,
                'invoice_count' => $todayCount,
                'today_expenses' => $todayExpenses,
                'net_cashflow' => $net,
                'low_stock_count' => $lowStock,
                'pending_sync' => $pendingSync,
            ], $startedAt);
        }

        // 2. Today's Sales (English + Roman Urdu: "aaj ki sales", "today sales", "kitni sale hui")
        if (preg_match('/(aaj\s*ki\s*sale|today.?s?\s*sale|kitni\s*sale|daily\s*sale|sales\s*dikhao)/i', $normalized)) {
            $sales = Sale::where('branch_id', $branchId)
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->get();
            $total = (float) $sales->sum('total_amount');
            $count = $sales->count();
            $avg = $count > 0 ? $total / $count : 0;

            return $this->response(
                'today_sales',
                sprintf(
                    "Aaj ki total sales: %s %.2f (%d invoices, average ticket %s %.2f).",
                    $currency,
                    $total,
                    $count,
                    $currency,
                    $avg
                ),
                ['total' => $total, 'count' => $count, 'average_ticket' => round($avg, 2)],
                $startedAt
            );
        }

        // 3. Low Stock / Expiring Soon (English + Roman Urdu: "kam stock", "low stock", "expiry")
        if (preg_match('/(low\s*stock|kam\s*stock|stock\s*khatam|reorder|expir)/i', $normalized)) {
            $lowItems = Product::where('branch_id', $branchId)
                ->where('is_service', false)
                ->whereColumn('stock_qty', '<=', 'reorder_level')
                ->orderBy('stock_qty')
                ->limit(8)
                ->get(['id', 'sku', 'name', 'stock_qty', 'reorder_level']);

            $expiring = Product::where('branch_id', $branchId)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', now()->addDays(30))
                ->orderBy('expiry_date')
                ->limit(5)
                ->get(['id', 'sku', 'name', 'batch_number', 'expiry_date']);

            $names = $lowItems->map(fn ($p) => "{$p->name} ({$p->stock_qty}/{$p->reorder_level})")->implode(', ');
            $reply = $lowItems->isEmpty()
                ? 'All inventory levels are healthy above reorder points.'
                : "Low-stock alert ({$lowItems->count()} items): {$names}.";

            if ($expiring->isNotEmpty()) {
                $reply .= " Also {$expiring->count()} batch(es) expiring within 30 days.";
            }

            return $this->response('inventory_alerts', $reply, [
                'low_stock' => $lowItems,
                'expiring_soon' => $expiring,
            ], $startedAt);
        }

        // 4. Add Expense by Command (e.g., "add expense 45 Milk & Supplies" or "kharcha add 500 Chai")
        if (preg_match('/(?:add\s*expense|kharcha\s*add)\s+(\d+(?:\.\d{1,2})?)\s+(.+)/i', $raw, $m)) {
            $amount = (float) $m[1];
            $title = trim($m[2]);

            $expense = Expense::create([
                'branch_id' => $branchId,
                'user_id' => $userId,
                'category' => 'Operations',
                'title' => $title,
                'amount' => $amount,
                'payment_method' => 'cash',
                'incurred_on' => now()->toDateString(),
                'notes' => 'Created via Zyra Command',
            ]);

            $this->outbox->record('expense', $expense->sync_uuid, 'append', [
                'category' => $expense->category,
                'title' => $expense->title,
                'amount' => (float) $expense->amount,
                'payment_method' => $expense->payment_method,
                'incurred_on' => $expense->incurred_on->format('Y-m-d'),
            ]);

            $this->audit->log($branchId, 'command.add_expense', 'expense', (string) $expense->id, [
                'title' => $title,
                'amount' => $amount,
            ], $userId, $actorName);

            return $this->response(
                'expense_created',
                sprintf("Done! Logged expense '%s' for %s %.2f (queued for PostgreSQL central sync and audit-logged).", $title, $currency, $amount),
                ['expense' => $expense],
                $startedAt,
                true
            );
        }

        // 5. Find Customer / Khata / Credit Balance
        if (preg_match('/(khata|credit|udhaar|owes|customer|find\s+customer\s+(.+))/i', $normalized, $m)) {
            $search = isset($m[2]) ? trim($m[2]) : null;
            $query = Customer::where('branch_id', $branchId);
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            } else {
                $query->where('credit_balance', '>', 0)->orderByDesc('credit_balance');
            }
            $customers = $query->limit(6)->get(['id', 'name', 'phone', 'credit_balance', 'wallet_balance', 'loyalty_points']);
            $totalReceivable = (float) Customer::where('branch_id', $branchId)->sum('credit_balance');

            $summary = $customers->map(fn ($c) => "{$c->name}: {$currency} {$c->credit_balance}")->implode(' · ');
            $reply = $customers->isEmpty()
                ? 'No matching customers or outstanding credit balances found.'
                : sprintf("Customer Khata / Receivables (Total %s %.2f): %s", $currency, $totalReceivable, $summary);

            return $this->response('customer_lookup', $reply, [
                'total_receivable' => $totalReceivable,
                'customers' => $customers,
            ], $startedAt);
        }

        // 6. Sync Status (MySQL Client <-> PostgreSQL Central)
        if (preg_match('/(sync|postgres|mysql|central|outbox)/i', $normalized)) {
            $pending = SyncOutbox::where('status', 'pending')->count();
            $failed = SyncOutbox::where('status', 'failed')->count();
            $synced = SyncOutbox::where('status', 'synced')->count();

            return $this->response(
                'sync_status',
                "Dual-DB Sync Status (MySQL Client → PostgreSQL Central): {$synced} synced, {$pending} pending in outbox, {$failed} failed awaiting retry.",
                ['synced' => $synced, 'pending' => $pending, 'failed' => $failed],
                $startedAt
            );
        }

        return $this->response(
            'help',
            "Zyra Command runs locally on your MySQL data (English + Roman Urdu). Try: 'business health', 'aaj ki sales dikhao', 'low stock', 'khata balances', 'sync status', or 'add expense 25 Packaging'.",
            [
                'suggestions' => [
                    'business health',
                    'aaj ki sales dikhao',
                    'low stock',
                    'khata balances',
                    'sync status',
                    'add expense 25 Packaging',
                ],
            ],
            $startedAt
        );
    }

    private function response(string $intent, string $message, array $data, float $startedAt, bool $mutated = false): array
    {
        return [
            'intent' => $intent,
            'message' => $message,
            'data' => $data,
            'mutated' => $mutated,
            'engine' => 'zyra-command-local-v1',
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }
}
