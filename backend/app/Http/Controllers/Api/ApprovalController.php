<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SalesClosing;
use App\Models\StockTransfer;
use App\Models\SyncOutbox;
use App\Models\User;
use App\Services\AuditChainService;
use App\Services\Sync\ClientToCentralSyncService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly SyncOutboxRecorder $outbox,
        private readonly ClientToCentralSyncService $pusher,
        private readonly AuditChainService $audit
    ) {}

    /**
     * List all Manager Approval Requests (Pending / Approved / Rejected) + live sync-gate counters.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'all');
        $query = ApprovalRequest::with('branch:id,code,name')->latest('id');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        return response()->json([
            'approvals' => $query->limit(100)->get(),
            'summary' => [
                'pending' => ApprovalRequest::where('status', 'pending')->count(),
                'approved' => ApprovalRequest::where('status', 'approved')->count(),
                'rejected' => ApprovalRequest::where('status', 'rejected')->count(),
                'outbox_awaiting_approval' => SyncOutbox::where('status', 'pending')
                    ->where('approval_status', 'pending_approval')
                    ->count(),
                'outbox_approved_ready' => SyncOutbox::whereIn('status', ['pending', 'failed'])
                    ->where('approval_status', 'approved')
                    ->count(),
            ],
        ]);
    }

    /**
     * Full Manager Inspection View: returns complete itemized details (invoices + line items,
     * OR product specs + variants + stock movement history), submitter profile, AND side-by-side
     * Expected (Head Office / Central) vs User Submitted reconciliation data.
     */
    public function show(int $id): JsonResponse
    {
        $approval = ApprovalRequest::with('branch:id,code,name')->findOrFail($id);
        $submitter = $approval->submitted_by
            ? User::with('branch:id,code,name')->find($approval->submitted_by)
            : null;
        $branchCode = $approval->branch?->code ?? config('pos.branch_code', 'BR-001');

        $submitterPayload = [
            'id' => $submitter?->id ?? $approval->submitted_by,
            'name' => $approval->submitted_by_name ?: ($submitter?->name ?? 'Branch Staff'),
            'username' => $submitter?->username,
            'email' => $submitter?->email,
            'role' => $submitter?->role,
            'designation' => $approval->submitted_by_designation ?: ($submitter?->designation ?: ucfirst($submitter?->role ?? 'Staff')),
            'assigned_shift' => $approval->submitted_by_shift ?: ($submitter?->assigned_shift ?: 'morning'),
            'branch' => $approval->branch?->name ?? $submitter?->branch?->name ?? 'Main Branch',
        ];

        $centralConnected = false;
        try {
            DB::connection('pgsql_central')->getPdo();
            $centralConnected = true;
        } catch (\Throwable) {
            $centralConnected = false;
        }

        $productPayload = null;
        $centralProductPayload = null;
        $stockMovements = [];
        $closingPayload = null;
        $expectedClosingPayload = null;
        $invoicesPayload = [];

        if ($approval->entity_type === 'inventory') {
            $product = Product::with(['category:id,name,color', 'variants'])->find($approval->entity_id);
            if ($product) {
                $productPayload = [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'General',
                    'unit' => $product->unit ?? 'pcs',
                    'cost_price' => (float) $product->cost_price,
                    'selling_price' => (float) $product->selling_price,
                    'stock_qty' => (int) $product->stock_qty,
                    'reorder_level' => (int) $product->reorder_level,
                    'batch_number' => $product->batch_number,
                    'expiry_date' => $product->expiry_date
                        ? ($product->expiry_date instanceof \DateTimeInterface
                            ? $product->expiry_date->format('Y-m-d')
                            : substr((string) $product->expiry_date, 0, 10))
                        : null,
                    'approval_status' => $product->approval_status,
                    'variants' => $product->variants->map(fn ($v) => [
                        'id' => $v->id,
                        'sku' => $v->sku,
                        'label' => $v->label,
                        'cost_price' => (float) $v->cost_price,
                        'selling_price' => (float) $v->selling_price,
                        'stock_qty' => (int) $v->stock_qty,
                    ])->values()->all(),
                ];

                $stockMovements = $product->movements()
                    ->latest('id')
                    ->limit(25)
                    ->get()
                    ->map(fn ($m) => [
                        'id' => $m->id,
                        'type' => $m->type,
                        'quantity_delta' => (int) $m->quantity_delta,
                        'stock_before' => (int) $m->stock_before,
                        'stock_after' => (int) $m->stock_after,
                        'notes' => $m->notes,
                        'created_at' => optional($m->created_at)->toIso8601String(),
                    ])->values()->all();

                // Side-by-side comparison against current Head Office (Central) product record
                $centralRow = null;
                if ($centralConnected) {
                    try {
                        $centralRow = DB::connection('pgsql_central')
                            ->table('central_products')
                            ->where('sync_uuid', $product->sync_uuid)
                            ->orWhere(function ($q) use ($branchCode, $product) {
                                $q->where('branch_code', $branchCode)->where('sku', $product->sku);
                            })
                            ->first();
                    } catch (\Throwable) {
                        $centralRow = null;
                    }
                }

                if ($centralRow) {
                    $centralStock = (int) $centralRow->stock_qty;
                    $centralCost = (float) $centralRow->cost_price;
                    $centralSelling = (float) $centralRow->selling_price;
                    $centralProductPayload = [
                        'exists_in_central' => true,
                        'central_connected' => $centralConnected,
                        'sku' => $centralRow->sku,
                        'name' => $centralRow->name,
                        'category_name' => $centralRow->category_name,
                        'cost_price' => $centralCost,
                        'selling_price' => $centralSelling,
                        'stock_qty' => $centralStock,
                        'reorder_level' => (int) $centralRow->reorder_level,
                        'stock_delta' => (int) $product->stock_qty - $centralStock,
                        'cost_delta' => round((float) $product->cost_price - $centralCost, 2),
                        'price_delta' => round((float) $product->selling_price - $centralSelling, 2),
                        'last_synced_at' => $centralRow->updated_at ?? $centralRow->source_updated_at ?? null,
                    ];
                } else {
                    $centralProductPayload = [
                        'exists_in_central' => false,
                        'central_connected' => $centralConnected,
                        'sku' => $product->sku,
                        'name' => $product->name,
                        'category_name' => $product->category?->name ?? 'General',
                        'cost_price' => 0.0,
                        'selling_price' => 0.0,
                        'stock_qty' => 0,
                        'reorder_level' => 0,
                        'stock_delta' => (int) $product->stock_qty,
                        'cost_delta' => (float) $product->cost_price,
                        'price_delta' => (float) $product->selling_price,
                        'last_synced_at' => null,
                    ];
                }
            }
        } elseif ($approval->entity_type === 'sales_closing') {
            $closing = SalesClosing::with(['branch:id,code,name'])->find($approval->entity_id);
            if ($closing) {
                $closingPayload = [
                    'id' => $closing->id,
                    'closing_no' => $closing->closing_no,
                    'period_type' => $closing->period_type,
                    'period_start' => $closing->period_start ? $closing->period_start->format('Y-m-d') : now()->toDateString(),
                    'period_end' => $closing->period_end ? $closing->period_end->format('Y-m-d') : now()->toDateString(),
                    'invoice_count' => (int) $closing->invoice_count,
                    'gross_sales' => (float) $closing->gross_sales,
                    'cash_total' => (float) $closing->cash_total,
                    'card_total' => (float) $closing->card_total,
                    'mobile_total' => (float) $closing->mobile_total,
                    'khata_total' => (float) $closing->khata_total,
                    'counted_cash' => (float) $closing->counted_cash,
                    'cash_variance' => (float) $closing->cash_variance,
                    'status' => $closing->status,
                    'notes' => $closing->notes,
                    'created_at' => optional($closing->created_at)->toIso8601String(),
                ];

                // Fetch invoices directly tied to this closing; if none linked (e.g. demo seeded closing), fall back to period sales
                $sales = Sale::with(['customer:id,name,phone', 'items', 'payments', 'user:id,name,designation,assigned_shift'])
                    ->where('sales_closing_id', $closing->id)
                    ->orderByDesc('id')
                    ->get();

                if ($sales->isEmpty()) {
                    $sales = Sale::with(['customer:id,name,phone', 'items', 'payments', 'user:id,name,designation,assigned_shift'])
                        ->where('branch_id', $closing->branch_id)
                        ->where('status', 'completed')
                        ->whereDate('created_at', '>=', $closingPayload['period_start'])
                        ->whereDate('created_at', '<=', $closingPayload['period_end'])
                        ->orderByDesc('id')
                        ->limit(50)
                        ->get();
                }

                // Collect SKUs to look up Central (Head Office) approved unit prices
                $skus = $sales->flatMap(fn ($s) => $s->items->pluck('sku'))->filter()->unique()->values()->all();
                $centralPriceMap = [];
                $centralSyncedInvoices = [];
                $centralSyncedCountInPeriod = 0;
                $centralSyncedTotalInPeriod = 0.0;

                if ($centralConnected) {
                    try {
                        if (! empty($skus)) {
                            $centralPriceMap = DB::connection('pgsql_central')
                                ->table('central_products')
                                ->whereIn('sku', $skus)
                                ->pluck('selling_price', 'sku')
                                ->map(fn ($p) => (float) $p)
                                ->all();
                        }

                        $invoiceNos = $sales->pluck('invoice_no')->filter()->values()->all();
                        if (! empty($invoiceNos)) {
                            $centralSyncedInvoices = DB::connection('pgsql_central')
                                ->table('central_sales')
                                ->whereIn('invoice_no', $invoiceNos)
                                ->pluck('total_amount', 'invoice_no')
                                ->map(fn ($t) => (float) $t)
                                ->all();
                        }

                        $periodStats = DB::connection('pgsql_central')
                            ->table('central_sales')
                            ->where('branch_code', $branchCode)
                            ->whereDate('sold_at', '>=', $closingPayload['period_start'])
                            ->whereDate('sold_at', '<=', $closingPayload['period_end'])
                            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total')
                            ->first();

                        $centralSyncedCountInPeriod = (int) ($periodStats->cnt ?? 0);
                        $centralSyncedTotalInPeriod = round((float) ($periodStats->total ?? 0), 2);
                    } catch (\Throwable) {
                        // Central lookup failed gracefully
                    }
                }

                // Local approved catalog fallback map for SKUs not yet pushed to Central
                $localPriceMap = ! empty($skus)
                    ? Product::whereIn('sku', $skus)->pluck('selling_price', 'sku')->map(fn ($p) => (float) $p)->all()
                    : [];

                $expectedGrossTotal = 0.0;
                $expectedSubtotalTotal = 0.0;
                $expectedTaxTotal = 0.0;
                $priceVarianceItems = 0;

                foreach ($sales as $sale) {
                    $invExpectedSubtotal = 0.0;
                    $mappedItems = [];

                    foreach ($sale->items as $item) {
                        $sku = (string) $item->sku;
                        $qty = (int) $item->quantity;
                        $userUnitPrice = (float) $item->unit_price;
                        $expectedUnitPrice = $centralPriceMap[$sku] ?? $localPriceMap[$sku] ?? $userUnitPrice;
                        $expectedLine = round($expectedUnitPrice * $qty, 2);
                        $userLine = (float) $item->line_total;
                        $priceDiff = round($userUnitPrice - $expectedUnitPrice, 2);

                        if (abs($priceDiff) > 0.009 || abs($userLine - $expectedLine) > 0.009) {
                            $priceVarianceItems++;
                        }

                        $invExpectedSubtotal += $expectedLine;

                        $mappedItems[] = [
                            'product_name' => $item->product_name,
                            'sku' => $sku,
                            'quantity' => $qty,
                            'expected_unit_price' => $expectedUnitPrice,
                            'unit_price' => $userUnitPrice,
                            'price_diff' => $priceDiff,
                            'discount_amount' => (float) ($item->discount_amount ?? 0),
                            'expected_line_total' => $expectedLine,
                            'line_total' => $userLine,
                            'price_source' => isset($centralPriceMap[$sku]) ? 'Head Office' : 'Branch Catalog',
                        ];
                    }

                    $taxAmount = (float) $sale->tax_amount;
                    $discountAmount = (float) $sale->discount_amount;
                    $invExpectedTotal = round($invExpectedSubtotal - $discountAmount + $taxAmount, 2);
                    $userTotal = (float) $sale->total_amount;

                    $expectedSubtotalTotal += $invExpectedSubtotal;
                    $expectedTaxTotal += $taxAmount;
                    $expectedGrossTotal += $invExpectedTotal;

                    $invoicesPayload[] = [
                        'id' => $sale->id,
                        'invoice_no' => $sale->invoice_no,
                        'customer_name' => $sale->customer?->name ?? 'Walk-in Customer',
                        'cashier_name' => $sale->user?->name ?? $submitterPayload['name'],
                        'subtotal' => (float) $sale->subtotal,
                        'discount_amount' => $discountAmount,
                        'tax_amount' => $taxAmount,
                        'total_amount' => $userTotal,
                        'expected_subtotal' => round($invExpectedSubtotal, 2),
                        'expected_total' => $invExpectedTotal,
                        'variance_amount' => round($userTotal - $invExpectedTotal, 2),
                        'already_in_central' => array_key_exists($sale->invoice_no, $centralSyncedInvoices),
                        'paid_amount' => (float) $sale->paid_amount,
                        'primary_payment_method' => $sale->primary_payment_method,
                        'status' => $sale->status,
                        'created_at' => optional($sale->created_at)->toIso8601String(),
                        'items' => $mappedItems,
                        'payments' => $sale->payments->map(fn ($p) => [
                            'method' => $p->method,
                            'amount' => (float) $p->amount,
                            'reference' => $p->reference,
                        ])->values()->all(),
                    ];
                }

                // If historical closing had no raw invoice rows in table, fall back expected totals to closing system values
                $finalExpectedGross = count($invoicesPayload) > 0 ? round($expectedGrossTotal, 2) : (float) $closing->gross_sales;
                $grossVariance = round((float) $closing->gross_sales - $finalExpectedGross, 2);
                $cashVariance = round((float) $closing->cash_variance, 2);

                $matchStatus = (abs($cashVariance) < 0.01 && abs($grossVariance) < 0.01 && $priceVarianceItems === 0)
                    ? 'matched'
                    : 'variance';

                $expectedClosingPayload = [
                    'source' => $centralConnected ? 'Head Office Central Pricing & System Expected' : 'Branch Catalog & System Expected',
                    'central_connected' => $centralConnected,
                    'central_synced_invoices_in_period' => $centralSyncedCountInPeriod,
                    'central_synced_total_in_period' => $centralSyncedTotalInPeriod,
                    'expected_invoice_count' => count($invoicesPayload) > 0 ? count($invoicesPayload) : (int) $closing->invoice_count,
                    'expected_subtotal' => round($expectedSubtotalTotal, 2),
                    'expected_tax' => round($expectedTaxTotal, 2),
                    'expected_gross_sales' => $finalExpectedGross,
                    'expected_cash' => (float) $closing->cash_total,
                    'expected_card' => (float) $closing->card_total,
                    'expected_mobile' => (float) $closing->mobile_total,
                    'expected_khata' => (float) $closing->khata_total,
                    'cash_variance' => $cashVariance,
                    'gross_variance' => $grossVariance,
                    'price_variance_items' => $priceVarianceItems,
                    'match_status' => $matchStatus,
                ];
            }
        }

        return response()->json([
            'approval' => $approval,
            'submitter' => $submitterPayload,
            'central_connected' => $centralConnected,
            'product' => $productPayload,
            'central_product' => $centralProductPayload,
            'stock_movements' => $stockMovements,
            'closing' => $closingPayload,
            'expected_closing' => $expectedClosingPayload,
            'invoices' => $invoicesPayload,
        ]);
    }

    /**
     * User submits a created/edited inventory item on MySQL Client to the Manager Approval Queue.
     * Captures submitting user's full name, designation, and assigned shift.
     */
    public function submitInventory(Request $request, int $productId): JsonResponse
    {
        $product = Product::with(['category', 'variants'])->findOrFail($productId);
        $branch = $product->branch ?? Branch::firstOrFail();
        $user = $this->resolveActor($request);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $submitterName = $user?->name ?? 'Branch Staff';
        $submitterDesignation = $user?->designation ?: ucfirst($user?->role ?? 'Staff');
        $submitterShift = $user?->assigned_shift ?: 'morning';

        $approval = DB::connection('mysql_client')->transaction(function () use (
            $product, $branch, $user, $validated, $submitterName, $submitterDesignation, $submitterShift
        ) {
            $product->update([
                'approval_status' => 'pending_approval',
                'submitted_by' => $user?->id,
            ]);

            $approval = ApprovalRequest::create([
                'branch_id' => $branch->id,
                'entity_type' => 'inventory',
                'entity_id' => $product->id,
                'reference_no' => $product->sku,
                'title' => "Inventory Approval: {$product->name} ({$product->sku})",
                'summary_json' => [
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'General',
                    'stock_qty' => (int) $product->stock_qty,
                    'cost_price' => (float) $product->cost_price,
                    'selling_price' => (float) $product->selling_price,
                    'notes' => $validated['notes'] ?? 'Submitted from branch for manager verification.',
                ],
                'status' => 'pending',
                'submitted_by' => $user?->id,
                'submitted_by_name' => $submitterName,
                'submitted_by_designation' => $submitterDesignation,
                'submitted_by_shift' => $submitterShift,
            ]);

            $existing = SyncOutbox::where('entity_type', 'product')
                ->where('entity_uuid', $product->sync_uuid)
                ->where('status', 'pending')
                ->where('approval_status', 'pending_approval')
                ->get();

            if ($existing->isEmpty()) {
                $this->outbox->record(
                    'product',
                    $product->sync_uuid,
                    'upsert',
                    [
                        ...$product->fresh()->toArray(),
                        'category_name' => $product->category?->name,
                        'variants' => $product->variants->toArray(),
                    ],
                    $branch->code,
                    'pending_approval',
                    $approval->id
                );
            } else {
                SyncOutbox::whereIn('id', $existing->pluck('id'))->update([
                    'approval_request_id' => $approval->id,
                ]);
            }

            $this->audit->log($branch->id, 'approval.submit_inventory', 'product', $product->sku, [
                'approval_request_id' => $approval->id,
                'stock_qty' => (int) $product->stock_qty,
                'designation' => $submitterDesignation,
                'shift' => $submitterShift,
            ], $user?->id, $submitterName);

            return $approval;
        });

        return response()->json([
            'message' => 'Submitted for manager approval.',
            'approval' => $approval,
            'product' => $product->fresh(['category', 'variants']),
        ], 201);
    }

    /**
     * Manager verifies and approves a pending request, unlocking its MySQL -> PostgreSQL Central sync
     * and triggering an immediate Central PostgreSQL push.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $approval = ApprovalRequest::findOrFail($id);

        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'This request has already been reviewed.'], 422);
        }

        $validated = $request->validate([
            'manager_pin' => ['nullable', 'string'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $approver = $this->resolveApprover($request, $validated['manager_pin'] ?? null);
        if (! $approver) {
            return response()->json([
                'message' => 'Manager or Owner authorization (or valid Manager PIN) is required to approve Central DB sync.',
            ], 403);
        }

        $now = now();

        DB::connection('mysql_client')->transaction(function () use ($approval, $approver, $validated, $now) {
            $approval->update([
                'status' => 'approved',
                'reviewed_by' => $approver->id,
                'reviewed_by_name' => $approver->name,
                'review_notes' => $validated['review_notes'] ?? 'Verified and approved for PostgreSQL Central sync.',
                'reviewed_at' => $now,
            ]);

            // Unlock entity-specific records & linked outbox rows
            if ($approval->entity_type === 'inventory') {
                $product = Product::find($approval->entity_id);
                if ($product) {
                    $product->update([
                        'approval_status' => 'approved',
                        'approved_by' => $approver->id,
                        'approved_at' => $now,
                    ]);

                    SyncOutbox::where(function ($q) use ($approval, $product) {
                        $q->where('approval_request_id', $approval->id)
                            ->orWhere(function ($q2) use ($product) {
                                $q2->where('entity_type', 'product')
                                    ->where('entity_uuid', $product->sync_uuid)
                                    ->where('status', 'pending');
                            });
                    })->update([
                        'approval_status' => 'approved',
                        'approval_request_id' => $approval->id,
                        'approved_by' => $approver->id,
                        'approved_at' => $now,
                    ]);
                }
            } elseif ($approval->entity_type === 'sales_closing') {
                $closing = SalesClosing::with('sales')->find($approval->entity_id);
                if ($closing) {
                    $closing->update([
                        'status' => 'approved',
                        'approved_by' => $approver->id,
                        'approved_at' => $now,
                    ]);

                    $saleUuids = $closing->sales->pluck('sync_uuid')->all();
                    Sale::where('sales_closing_id', $closing->id)->update([
                        'approval_status' => 'approved',
                        'approved_by' => $approver->id,
                        'approved_at' => $now,
                    ]);

                    SyncOutbox::where(function ($q) use ($approval, $saleUuids) {
                        $q->where('approval_request_id', $approval->id);
                        if (! empty($saleUuids)) {
                            $q->orWhere(function ($q2) use ($saleUuids) {
                                $q2->where('entity_type', 'sale')
                                    ->whereIn('entity_uuid', $saleUuids)
                                    ->where('status', 'pending');
                            });
                        }
                    })->update([
                        'approval_status' => 'approved',
                        'approval_request_id' => $approval->id,
                        'approved_by' => $approver->id,
                        'approved_at' => $now,
                    ]);
                }
            } elseif ($approval->entity_type === 'purchase') {
                $purchase = Purchase::find($approval->entity_id);
                if ($purchase) {
                    SyncOutbox::where('entity_type', 'purchase')
                        ->where('entity_uuid', $purchase->sync_uuid)
                        ->update([
                            'approval_status' => 'approved',
                            'approval_request_id' => $approval->id,
                            'approved_by' => $approver->id,
                            'approved_at' => $now,
                        ]);
                }
            } elseif ($approval->entity_type === 'stock_transfer') {
                $transfer = StockTransfer::find($approval->entity_id);
                if ($transfer) {
                    SyncOutbox::where('entity_type', 'stock_transfer')
                        ->where('entity_uuid', $transfer->sync_uuid)
                        ->update([
                            'approval_status' => 'approved',
                            'approval_request_id' => $approval->id,
                            'approved_by' => $approver->id,
                            'approved_at' => $now,
                        ]);
                }
            } else {
                SyncOutbox::where('approval_request_id', $approval->id)->update([
                    'approval_status' => 'approved',
                    'approved_by' => $approver->id,
                    'approved_at' => $now,
                ]);
            }

            $this->audit->log($approval->branch_id, 'approval.approved', $approval->entity_type, $approval->reference_no, [
                'approval_request_id' => $approval->id,
                'approver' => $approver->name,
                'notes' => $validated['review_notes'] ?? null,
            ], $approver->id, $approver->name);
        });

        // Immediately attempt PostgreSQL Central sync for newly approved items
        $syncResult = $this->pusher->pushPending();
        $syncedNow = in_array($syncResult['status'] ?? '', ['completed', 'partial'], true)
            && ($syncResult['events_applied'] ?? 0) > 0;

        if ($syncedNow) {
            $approval->update(['synced_to_central' => true]);
            if ($approval->entity_type === 'sales_closing') {
                SalesClosing::where('id', $approval->entity_id)->update(['synced_to_central' => true]);
            }
        }

        return response()->json([
            'message' => $syncedNow
                ? 'Approved and synced with Head Office.'
                : 'Approved. Will sync with Head Office once online.',
            'approval' => $approval->fresh(),
            'sync_result' => $syncResult,
        ]);
    }

    /**
     * Manager rejects a pending submission — blocks it from syncing to Head Office.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $approval = ApprovalRequest::findOrFail($id);

        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'This request has already been reviewed.'], 422);
        }

        $validated = $request->validate([
            'manager_pin' => ['nullable', 'string'],
            'review_notes' => ['required', 'string', 'max:500'],
        ]);

        $approver = $this->resolveApprover($request, $validated['manager_pin'] ?? null);
        if (! $approver) {
            return response()->json([
                'message' => 'Manager authorization or valid PIN is required.',
            ], 403);
        }

        $now = now();

        DB::connection('mysql_client')->transaction(function () use ($approval, $approver, $validated, $now) {
            $approval->update([
                'status' => 'rejected',
                'reviewed_by' => $approver->id,
                'reviewed_by_name' => $approver->name,
                'review_notes' => $validated['review_notes'],
                'reviewed_at' => $now,
            ]);

            if ($approval->entity_type === 'inventory') {
                Product::where('id', $approval->entity_id)->update(['approval_status' => 'rejected']);
            } elseif ($approval->entity_type === 'sales_closing') {
                SalesClosing::where('id', $approval->entity_id)->update(['status' => 'rejected']);
                // Release sales back to unsubmitted so cashier can correct and resubmit closing
                Sale::where('sales_closing_id', $approval->entity_id)->update([
                    'approval_status' => 'unsubmitted',
                    'sales_closing_id' => null,
                ]);
            }

            SyncOutbox::where('approval_request_id', $approval->id)->update([
                'approval_status' => 'rejected',
                'last_error' => 'Rejected by Manager: '.$validated['review_notes'],
            ]);

            $this->audit->log($approval->branch_id, 'approval.rejected', $approval->entity_type, $approval->reference_no, [
                'approval_request_id' => $approval->id,
                'reason' => $validated['review_notes'],
            ], $approver->id, $approver->name);
        });

        return response()->json([
            'message' => 'Submission rejected and returned for review.',
            'approval' => $approval->fresh(),
        ]);
    }

    private function resolveActor(Request $request): ?User
    {
        if ($u = $request->user()) {
            return $u;
        }
        if ($uid = $request->header('X-Adom-User-Id')) {
            if ($found = User::find((int) $uid)) {
                return $found;
            }
        }
        if ($email = $request->header('X-Adom-User-Email')) {
            if ($found = User::where('email', $email)->first()) {
                return $found;
            }
        }

        return User::first();
    }

    private function resolveApprover(Request $request, ?string $pin): ?User
    {
        if ($pin) {
            $byPin = User::whereIn('role', ['owner', 'manager'])
                ->get()
                ->first(fn (User $u) => $u->manager_pin && Hash::check($pin, $u->manager_pin));
            if ($byPin) {
                return $byPin;
            }
        }

        $authUser = $this->resolveActor($request);
        if ($authUser && in_array($authUser->role, ['owner', 'manager'], true)) {
            return $authUser;
        }

        return null;
    }
}
