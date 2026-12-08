<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\FloorUnit;
use App\Models\HeldCart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\AuditChainService;
use App\Services\EscPosReceiptService;
use App\Services\InventoryService;
use App\Services\SimplePdfGenerator;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditChainService $audit,
        private readonly SyncOutboxRecorder $outbox,
        private readonly EscPosReceiptService $escpos,
        private readonly SimplePdfGenerator $pdf
    ) {}

    public function catalog(Request $request): JsonResponse
    {
        $branch = Branch::first();
        $branchId = $branch?->id ?? 1;

        $productQuery = Product::with(['category:id,name,color', 'variants'])
            ->where('branch_id', $branchId)
            ->where('is_active', true);

        if ($search = trim((string) $request->query('search', ''))) {
            $productQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->query('category_id')) {
            $productQuery->where('category_id', (int) $catId);
        }

        $totalProducts = (clone $productQuery)->count();
        $limit = min(200, max(20, (int) $request->query('limit', 60)));

        return response()->json([
            'branch' => $branch,
            'settings' => Setting::getMap($branchId),
            'categories' => Category::where('branch_id', $branchId)->orderBy('sort_order')->get(),
            'products' => $productQuery->orderBy('id')->limit($limit)->get(),
            'total_products' => $totalProducts,
            'customers' => Customer::where('branch_id', $branchId)->orderBy('name')->limit(200)->get(),
            'held_carts' => HeldCart::with('customer:id,name')->where('branch_id', $branchId)->latest()->get(),
        ]);
    }

    public function findByBarcode(string $barcode): JsonResponse
    {
        $variant = ProductVariant::with('product')->where('barcode', $barcode)->orWhere('sku', $barcode)->first();
        if ($variant) {
            return response()->json(['type' => 'variant', 'product' => $variant->product, 'variant' => $variant]);
        }

        $product = Product::with('variants')->where('barcode', $barcode)->orWhere('sku', $barcode)->first();
        if (! $product) {
            return response()->json(['message' => 'Item not found for barcode/SKU.'], 404);
        }

        return response()->json(['type' => 'product', 'product' => $product, 'variant' => null]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'floor_unit_id' => ['nullable', 'integer'],
            'held_cart_id' => ['nullable', 'integer'],
            'channel' => ['nullable', 'in:pos,floor,express,online'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.custom_name' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'in:cash,card,mobile,wallet,khata'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string', 'max:80'],
        ]);

        $branch = Branch::firstOrFail();
        $user = $request->user();

        $sale = DB::connection('mysql_client')->transaction(function () use ($validated, $branch, $user) {
            $subtotal = 0;
            $itemDiscountSum = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $row) {
                $qty = (int) $row['quantity'];
                $itemDisc = round((float) ($row['discount_amount'] ?? 0), 2);

                // Custom service line item (inspired by mailmug/laravel-easy-pos service invoicing)
                if (empty($row['product_id'])) {
                    $unitPrice = (float) ($row['unit_price'] ?? 0);
                    $grossLine = round($unitPrice * $qty, 2);
                    $lineTotal = max(0, round($grossLine - $itemDisc, 2));
                    $subtotal += $grossLine;
                    $itemDiscountSum += $itemDisc;

                    $preparedItems[] = [
                        'product' => null,
                        'variant' => null,
                        'product_name' => $row['custom_name'] ?? 'Custom Service',
                        'sku' => 'SVC-CUSTOM',
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'cost_price' => 0,
                        'discount_amount' => $itemDisc,
                        'line_total' => $lineTotal,
                    ];
                    continue;
                }

                $product = Product::findOrFail($row['product_id']);
                $variant = ! empty($row['variant_id']) ? ProductVariant::find($row['variant_id']) : null;
                $unitPrice = isset($row['unit_price'])
                    ? (float) $row['unit_price']
                    : (float) ($variant ? $variant->selling_price : $product->selling_price);
                $costPrice = (float) ($variant ? $variant->cost_price : $product->cost_price);
                $grossLine = round($unitPrice * $qty, 2);
                $lineTotal = max(0, round($grossLine - $itemDisc, 2));
                $subtotal += $grossLine;
                $itemDiscountSum += $itemDisc;

                $preparedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'product_name' => $variant ? "{$product->name} ({$variant->label})" : $product->name,
                    'sku' => $variant ? $variant->sku : $product->sku,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'cost_price' => $costPrice,
                    'discount_amount' => $itemDisc,
                    'line_total' => $lineTotal,
                ];
            }

            $cartDiscount = round((float) ($validated['discount_amount'] ?? 0), 2);
            $totalDiscount = round($cartDiscount + $itemDiscountSum, 2);
            $taxable = max(0, $subtotal - $totalDiscount);
            $taxRate = isset($validated['tax_rate']) ? (float) $validated['tax_rate'] : (float) $branch->tax_rate;
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);

            $paidAmount = round(collect($validated['payments'])->sum('amount'), 2);
            $changeAmount = max(0, round($paidAmount - $totalAmount, 2));
            $primaryMethod = count($validated['payments']) > 1 ? 'split' : $validated['payments'][0]['method'];

            $invoiceNo = sprintf('ZYR-%s-%s', now()->format('Ymd'), Str::upper(Str::random(5)));

            $sale = Sale::create([
                'invoice_no' => $invoiceNo,
                'branch_id' => $branch->id,
                'user_id' => $user?->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'floor_unit_id' => $validated['floor_unit_id'] ?? null,
                'channel' => $validated['channel'] ?? 'pos',
                'status' => 'completed',
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'primary_payment_method' => $primaryMethod,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']?->id,
                    'variant_id' => $item['variant']?->id,
                    'product_name' => $item['product_name'],
                    'sku' => $item['sku'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'discount_amount' => $item['discount_amount'],
                    'line_total' => $item['line_total'],
                ]);

                if ($item['product'] && ! $item['product']->is_service) {
                    $this->inventory->moveStock(
                        $item['product'],
                        -$item['quantity'],
                        'sale',
                        $item['variant'],
                        'sale',
                        $invoiceNo,
                        $user?->id,
                        "POS Checkout {$invoiceNo}"
                    );
                }
            }

            $cashReceived = 0;
            $customer = ! empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : null;

            foreach ($validated['payments'] as $payment) {
                SalePayment::create([
                    'sale_id' => $sale->id,
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'reference' => $payment['reference'] ?? null,
                ]);

                if ($payment['method'] === 'cash') {
                    $cashReceived += max(0, (float) $payment['amount'] - $changeAmount);
                }

                if ($customer && $payment['method'] === 'khata') {
                    $customer->increment('credit_balance', (float) $payment['amount']);
                    $customer->increment('version');
                    CustomerLedgerEntry::create([
                        'branch_id' => $branch->id,
                        'customer_id' => $customer->id,
                        'user_id' => $user?->id,
                        'entry_type' => 'credit_charge',
                        'amount' => (float) $payment['amount'],
                        'balance_after' => (float) $customer->fresh()->credit_balance,
                        'payment_method' => 'khata',
                        'reference_no' => $invoiceNo,
                        'notes' => "Credit sale {$invoiceNo}",
                    ]);
                }

                if ($customer && $payment['method'] === 'wallet') {
                    $newWallet = max(0, (float) $customer->wallet_balance - (float) $payment['amount']);
                    $customer->update(['wallet_balance' => $newWallet, 'version' => $customer->version + 1]);
                    CustomerLedgerEntry::create([
                        'branch_id' => $branch->id,
                        'customer_id' => $customer->id,
                        'user_id' => $user?->id,
                        'entry_type' => 'wallet_spend',
                        'amount' => -(float) $payment['amount'],
                        'balance_after' => $newWallet,
                        'payment_method' => 'wallet',
                        'reference_no' => $invoiceNo,
                        'notes' => "Wallet spend on {$invoiceNo}",
                    ]);
                }
            }

            if ($customer) {
                $earnedPoints = (int) floor($totalAmount / 10);
                $customer->update([
                    'total_spent' => (float) $customer->total_spent + $totalAmount,
                    'visits_count' => $customer->visits_count + 1,
                    'loyalty_points' => $customer->loyalty_points + $earnedPoints,
                    'version' => $customer->version + 1,
                ]);
                $this->outbox->record('customer', $customer->sync_uuid, 'upsert', $customer->fresh()->toArray(), $branch->code);
            }

            if ($cashReceived > 0) {
                $shift = Shift::where('branch_id', $branch->id)->where('status', 'open')->latest()->first();
                if ($shift) {
                    $shift->increment('expected_cash', $cashReceived);
                }
            }

            if (! empty($validated['floor_unit_id'])) {
                FloorUnit::where('id', $validated['floor_unit_id'])->update([
                    'status' => 'available',
                    'current_bill' => 0,
                    'occupied_since' => null,
                ]);
            }

            if (! empty($validated['held_cart_id'])) {
                HeldCart::where('id', $validated['held_cart_id'])->delete();
            }

            $sale->load(['items', 'payments', 'customer', 'branch']);

            $this->outbox->record('sale', $sale->sync_uuid, 'append', [
                'invoice_no' => $sale->invoice_no,
                'customer_uuid' => $sale->customer?->sync_uuid,
                'channel' => $sale->channel,
                'status' => $sale->status,
                'subtotal' => (float) $sale->subtotal,
                'discount_amount' => (float) $sale->discount_amount,
                'tax_amount' => (float) $sale->tax_amount,
                'total_amount' => (float) $sale->total_amount,
                'paid_amount' => (float) $sale->paid_amount,
                'primary_payment_method' => $sale->primary_payment_method,
                'items' => $sale->items->toArray(),
                'payments' => $sale->payments->toArray(),
                'sold_at' => $sale->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'created_at' => $sale->created_at?->toIso8601String() ?? now()->toIso8601String(),
            ], $branch->code);

            $this->audit->log(
                $branch->id,
                'pos.checkout',
                'sale',
                $sale->invoice_no,
                ['total' => (float) $sale->total_amount, 'method' => $sale->primary_payment_method],
                $user?->id,
                $user?->name ?? 'Cashier'
            );

            return $sale;
        });

        return response()->json([
            'message' => 'Sale completed and queued for central PostgreSQL sync.',
            'sale' => $sale,
        ], 201);
    }

    public function sales(): JsonResponse
    {
        return response()->json([
            'sales' => Sale::with(['items', 'payments', 'customer:id,name,phone'])->latest()->limit(60)->get(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'sale' => Sale::with(['items', 'payments', 'customer', 'branch'])->findOrFail($id),
        ]);
    }

    public function escpos(Request $request, int $id): JsonResponse
    {
        $sale = Sale::with(['items', 'payments', 'customer', 'branch'])->findOrFail($id);
        $width = $request->query('width');

        return response()->json($this->escpos->build($sale, $width ? (string) $width : null));
    }

    public function pdf(int $id): Response
    {
        $sale = Sale::with(['items', 'payments', 'customer', 'branch'])->findOrFail($id);
        $lines = [
            "Invoice No : {$sale->invoice_no}",
            'Date       : ' . ($sale->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i')),
            'Branch     : ' . ($sale->branch?->name ?? 'Flagship Counter') . ' (' . ($sale->branch?->code ?? 'BR-001') . ')',
            'Customer   : ' . ($sale->customer?->name ?? 'Walk-in Customer'),
            'Status     : ' . strtoupper($sale->status),
            str_repeat('-', 78),
            sprintf('%-38s %6s %10s %10s %10s', 'ITEM', 'QTY', 'PRICE', 'DISC', 'TOTAL'),
            str_repeat('-', 78),
        ];

        foreach ($sale->items as $it) {
            $lines[] = sprintf(
                '%-38s %6d %10.2f %10.2f %10.2f',
                mb_substr($it->product_name, 0, 38),
                $it->quantity,
                (float) $it->unit_price,
                (float) $it->discount_amount,
                (float) $it->line_total
            );
        }

        $lines[] = str_repeat('-', 78);
        $lines[] = sprintf('%65s %12.2f', 'SUBTOTAL :', (float) $sale->subtotal);
        $lines[] = sprintf('%65s %12.2f', 'DISCOUNT :', (float) $sale->discount_amount);
        $lines[] = sprintf('%65s %12.2f', 'TAX      :', (float) $sale->tax_amount);
        $lines[] = sprintf('%65s %12.2f', 'TOTAL    :', (float) $sale->total_amount);
        $lines[] = '';
        foreach ($sale->payments as $p) {
            $lines[] = sprintf('Payment (%s): $%.2f %s', strtoupper($p->method), (float) $p->amount, $p->reference ?? '');
        }

        $binary = $this->pdf->renderReport('ZYRA POS - SALES INVOICE', $sale->invoice_no, $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $sale->invoice_no . '.pdf"',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Held / Parked Carts (Posnic offline till & laravel-easy-pos cart persistence)
    |--------------------------------------------------------------------------
    */
    public function heldCarts(): JsonResponse
    {
        return response()->json([
            'held_carts' => HeldCart::with('customer:id,name')->latest()->get(),
        ]);
    }

    public function holdCart(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference_label' => ['required', 'string', 'max:80'],
            'customer_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'estimated_total' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $branch = Branch::firstOrFail();

        $held = HeldCart::create([
            'branch_id' => $branch->id,
            'user_id' => $request->user()?->id,
            'customer_id' => $validated['customer_id'] ?? null,
            'reference_label' => $validated['reference_label'],
            'items_json' => $validated['items'],
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'estimated_total' => $validated['estimated_total'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['held_cart' => $held->load('customer:id,name')], 201);
    }

    public function deleteHeldCart(int $id): JsonResponse
    {
        HeldCart::where('id', $id)->delete();

        return response()->json(['message' => 'Held cart removed.']);
    }

    public function refund(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $sale = Sale::with(['items', 'payments', 'branch', 'customer'])->findOrFail($id);
        if ($sale->status === 'refunded') {
            return response()->json(['message' => 'Sale has already been refunded.'], 422);
        }

        $user = $request->user();

        DB::connection('mysql_client')->transaction(function () use ($sale, $validated, $user) {
            $sale->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_reason' => $validated['reason'],
                'synced_to_central' => false,
            ]);

            foreach ($sale->items as $item) {
                if (! $item->product_id) {
                    continue;
                }
                $product = Product::find($item->product_id);
                $variant = $item->variant_id ? ProductVariant::find($item->variant_id) : null;
                if ($product && ! $product->is_service) {
                    $this->inventory->moveStock(
                        $product,
                        +$item->quantity,
                        'refund_reversal',
                        $variant,
                        'sale_refund',
                        $sale->invoice_no,
                        $user?->id,
                        "Atomic refund reversal: {$validated['reason']}"
                    );
                }
            }

            $this->outbox->record('sale', $sale->sync_uuid, 'upsert', [
                'invoice_no' => $sale->invoice_no,
                'customer_uuid' => $sale->customer?->sync_uuid,
                'channel' => $sale->channel,
                'status' => 'refunded',
                'subtotal' => (float) $sale->subtotal,
                'discount_amount' => (float) $sale->discount_amount,
                'tax_amount' => (float) $sale->tax_amount,
                'total_amount' => (float) $sale->total_amount,
                'paid_amount' => (float) $sale->paid_amount,
                'primary_payment_method' => $sale->primary_payment_method,
                'items' => $sale->items->toArray(),
                'payments' => $sale->payments->toArray(),
                'sold_at' => $sale->created_at?->toIso8601String(),
                'refunded_at' => now()->toIso8601String(),
            ], $sale->branch?->code);

            $this->audit->log(
                $sale->branch_id,
                'pos.refund',
                'sale',
                $sale->invoice_no,
                ['reason' => $validated['reason'], 'amount' => (float) $sale->total_amount],
                $user?->id,
                $user?->name ?? 'Manager'
            );
        });

        return response()->json([
            'message' => 'Sale refunded and stock atomically reversed.',
            'sale' => $sale->fresh(['items', 'payments']),
        ]);
    }
}
