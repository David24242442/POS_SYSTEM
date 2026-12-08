<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\AuditChainService;
use App\Services\InventoryService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Suppliers & Purchase Orders controller (inspired by WorkTeam01/SimplePOS Compra module).
 * Receiving a Purchase Order atomically increments inventory and queues PostgreSQL central sync.
 */
class PurchaseController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditChainService $audit,
        private readonly SyncOutboxRecorder $outbox
    ) {}

    public function suppliers(): JsonResponse
    {
        return response()->json([
            'suppliers' => Supplier::withCount('purchases')->orderBy('name')->get(),
        ]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = Branch::firstOrFail();
        $supplier = Supplier::create([...$validated, 'branch_id' => $branch->id]);

        $this->outbox->record('supplier', $supplier->sync_uuid, 'upsert', $supplier->toArray(), $branch->code);

        return response()->json(['supplier' => $supplier], 201);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'purchases' => Purchase::with(['supplier:id,name,phone', 'items'])->latest()->limit(60)->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:mysql_client.suppliers,id'],
            'receive_now' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:mysql_client.products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $branch = Branch::firstOrFail();
        $user = $request->user();

        $purchase = DB::connection('mysql_client')->transaction(function () use ($validated, $branch, $user) {
            $subtotal = 0;
            $rows = [];
            foreach ($validated['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $lineTotal = round((float) $row['unit_cost'] * (int) $row['quantity'], 2);
                $subtotal += $lineTotal;
                $rows[] = ['product' => $product, 'qty' => (int) $row['quantity'], 'cost' => (float) $row['unit_cost'], 'line_total' => $lineTotal];
            }

            $poNumber = 'PO-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));
            $receiveNow = (bool) ($validated['receive_now'] ?? false);

            $purchase = Purchase::create([
                'po_number' => $poNumber,
                'branch_id' => $branch->id,
                'supplier_id' => $validated['supplier_id'],
                'user_id' => $user?->id,
                'status' => $receiveNow ? 'received' : 'ordered',
                'subtotal' => $subtotal,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'notes' => $validated['notes'] ?? null,
                'received_at' => $receiveNow ? now() : null,
            ]);

            foreach ($rows as $r) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $r['product']->id,
                    'product_name' => $r['product']->name,
                    'sku' => $r['product']->sku,
                    'quantity' => $r['qty'],
                    'unit_cost' => $r['cost'],
                    'line_total' => $r['line_total'],
                ]);

                if ($receiveNow) {
                    $r['product']->update(['cost_price' => $r['cost']]);
                    $this->inventory->moveStock(
                        $r['product'],
                        +$r['qty'],
                        'restock',
                        null,
                        'purchase',
                        $poNumber,
                        $user?->id,
                        "Received PO {$poNumber}"
                    );
                }
            }

            $purchase->load(['supplier', 'items']);
            $this->outbox->record('purchase', $purchase->sync_uuid, 'upsert', [
                'po_number' => $purchase->po_number,
                'supplier_name' => $purchase->supplier?->name,
                'status' => $purchase->status,
                'total_amount' => (float) $purchase->total_amount,
                'items' => $purchase->items->toArray(),
                'received_at' => $purchase->received_at?->toIso8601String(),
            ], $branch->code);

            $this->audit->log($branch->id, 'purchase.create', 'purchase', $poNumber, [
                'supplier' => $purchase->supplier?->name,
                'total' => (float) $purchase->total_amount,
                'status' => $purchase->status,
            ], $user?->id, $user?->name ?? 'Owner');

            return $purchase;
        });

        return response()->json(['purchase' => $purchase], 201);
    }

    public function receive(Request $request, int $id): JsonResponse
    {
        $purchase = Purchase::with(['items', 'supplier', 'branch'])->findOrFail($id);
        if ($purchase->status === 'received') {
            return response()->json(['message' => 'Purchase order already received.'], 422);
        }

        $user = $request->user();

        DB::connection('mysql_client')->transaction(function () use ($purchase, $user) {
            $purchase->update([
                'status' => 'received',
                'received_at' => now(),
            ]);

            foreach ($purchase->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->update(['cost_price' => $item->unit_cost]);
                    $this->inventory->moveStock(
                        $product,
                        +$item->quantity,
                        'restock',
                        null,
                        'purchase',
                        $purchase->po_number,
                        $user?->id,
                        "Goods receipt for {$purchase->po_number}"
                    );
                }
            }

            $this->outbox->record('purchase', $purchase->sync_uuid, 'upsert', [
                'po_number' => $purchase->po_number,
                'supplier_name' => $purchase->supplier?->name,
                'status' => 'received',
                'total_amount' => (float) $purchase->total_amount,
                'items' => $purchase->items->toArray(),
                'received_at' => now()->toIso8601String(),
            ], $purchase->branch?->code);

            $this->audit->log($purchase->branch_id, 'purchase.receive', 'purchase', $purchase->po_number, [
                'items' => $purchase->items->count(),
                'total' => (float) $purchase->total_amount,
            ], $user?->id, $user?->name ?? 'Manager');
        });

        return response()->json([
            'message' => 'Purchase order received and stock incremented.',
            'purchase' => $purchase->fresh(['supplier', 'items']),
        ]);
    }
}
