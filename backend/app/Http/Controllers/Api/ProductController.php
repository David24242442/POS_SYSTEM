<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\AuditChainService;
use App\Services\InventoryService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditChainService $audit,
        private readonly SyncOutboxRecorder $outbox
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category:id,name,color', 'variants'])->orderByDesc('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($request->boolean('low_stock')) {
            $query->where('is_service', false)->whereColumn('stock_qty', '<=', 'reorder_level');
        }

        $perPage = min(100, max(10, (int) $request->query('per_page', 50)));
        $page = max(1, (int) $request->query('page', 1));
        $total = (clone $query)->count();
        $products = $query->forPage($page, $perPage)->get();

        return response()->json([
            'products' => $products,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ]);
    }

    public function seedTenThousand(Request $request, \App\Services\BulkSkuGeneratorService $generator): JsonResponse
    {
        $target = min(20000, max(100, (int) $request->input('count', 10000)));
        $result = $generator->ensureSkuCount($target);

        return response()->json([
            'message' => "Inventory ready with {$result['total']} SKUs ({$result['created']} added in {$result['duration_ms']}ms).",
            ...$result,
        ], 201);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'sku' => ['required', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:24'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'batch_number' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
            'is_service' => ['nullable', 'boolean'],
            'submit_for_approval' => ['nullable', 'boolean'],
        ]);

        $submitNow = (bool) ($validated['submit_for_approval'] ?? false);
        unset($validated['submit_for_approval']);

        $branch = Branch::firstOrFail();
        $user = $request->user()
            ?? ($request->header('X-Adom-User-Id') ? \App\Models\User::find((int) $request->header('X-Adom-User-Id')) : null)
            ?? ($request->header('X-Adom-User-Email') ? \App\Models\User::where('email', $request->header('X-Adom-User-Email'))->first() : null)
            ?? \App\Models\User::first();

        $submitterName = $user?->name ?? 'Branch Staff';
        $submitterDesignation = $user?->designation ?: ucfirst($user?->role ?? 'Staff');
        $submitterShift = $user?->assigned_shift ?: 'morning';

        $product = Product::create([
            ...$validated,
            'branch_id' => $branch->id,
            'cost_price' => $validated['cost_price'] ?? 0,
            'stock_qty' => $validated['stock_qty'] ?? 0,
            'reorder_level' => $validated['reorder_level'] ?? 10,
            'approval_status' => $submitNow ? 'pending_approval' : 'draft',
            'submitted_by' => $submitNow ? $user?->id : null,
        ]);

        $approvalRequestId = null;
        if ($submitNow) {
            $approval = \App\Models\ApprovalRequest::create([
                'branch_id' => $branch->id,
                'entity_type' => 'inventory',
                'entity_id' => $product->id,
                'reference_no' => $product->sku,
                'title' => "Inventory Approval: {$product->name} ({$product->sku})",
                'summary_json' => [
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'name' => $product->name,
                    'stock_qty' => (int) $product->stock_qty,
                    'cost_price' => (float) $product->cost_price,
                    'selling_price' => (float) $product->selling_price,
                ],
                'status' => 'pending',
                'submitted_by' => $user?->id,
                'submitted_by_name' => $submitterName,
                'submitted_by_designation' => $submitterDesignation,
                'submitted_by_shift' => $submitterShift,
            ]);
            $approvalRequestId = $approval->id;
        }

        // Recorded as pending_approval on MySQL Client: CANNOT sync to PostgreSQL Central until Manager approves
        $this->outbox->record('product', $product->sync_uuid, 'upsert', [
            ...$product->toArray(),
            'category_name' => $product->category?->name,
            'variants' => [],
        ], $branch->code, 'pending_approval', $approvalRequestId);

        $this->audit->log($branch->id, 'inventory.create_product', 'product', $product->sku, [
            'name' => $product->name,
            'price' => (float) $product->selling_price,
            'approval_status' => $product->approval_status,
            'designation' => $submitterDesignation,
            'shift' => $submitterShift,
        ], $user?->id, $submitterName);

        return response()->json(['product' => $product->load(['category', 'variants'])], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'cost_price' => ['sometimes', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'numeric', 'min:0'],
            'reorder_level' => ['sometimes', 'integer', 'min:0'],
            'batch_number' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product->update([
            ...$validated,
            'approval_status' => 'draft',
            'version' => $product->version + 1,
        ]);

        $this->outbox->record('product', $product->sync_uuid, 'upsert', [
            ...$product->fresh()->toArray(),
            'category_name' => $product->category?->name,
            'variants' => $product->variants()->get()->toArray(),
        ], null, 'pending_approval');

        return response()->json(['product' => $product->fresh(['category', 'variants'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => false, 'version' => $product->version + 1]);

        return response()->json(['message' => 'Product archived.']);
    }

    public function generateVariantMatrix(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'options' => ['required', 'array', 'min:1'],
            'default_stock' => ['nullable', 'integer', 'min:0'],
        ]);

        $variants = $this->inventory->generateVariantMatrix(
            $product,
            $validated['options'],
            $validated['default_stock'] ?? 10
        );

        $this->outbox->record('product', $product->sync_uuid, 'upsert', [
            ...$product->fresh()->toArray(),
            'category_name' => $product->category?->name,
            'variants' => $product->variants()->get()->toArray(),
        ]);

        return response()->json([
            'message' => count($variants).' variants generated.',
            'variants' => $variants,
            'product' => $product->fresh(['category', 'variants']),
        ], 201);
    }

    public function adjustStock(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'quantity_delta' => ['required', 'integer', 'not_in:0'],
            'type' => ['required', 'in:restock,adjustment,transfer_in,transfer_out'],
            'variant_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $variant = ! empty($validated['variant_id']) ? ProductVariant::find($validated['variant_id']) : null;

        $movement = $this->inventory->moveStock(
            $product,
            (int) $validated['quantity_delta'],
            $validated['type'],
            $variant,
            'manual_adjustment',
            null,
            $request->user()?->id,
            $validated['notes'] ?? null
        );

        $this->audit->log($product->branch_id, 'inventory.adjust_stock', 'product', $product->sku, [
            'delta' => $validated['quantity_delta'],
            'type' => $validated['type'],
            'after' => $movement->stock_after,
        ], $request->user()?->id, $request->user()?->name ?? 'Manager');

        return response()->json([
            'movement' => $movement,
            'product' => $product->fresh(['category', 'variants']),
        ]);
    }

    public function movements(): JsonResponse
    {
        return response()->json([
            'movements' => StockMovement::with(['product:id,name,sku', 'variant:id,label,sku'])
                ->latest()
                ->limit(60)
                ->get(),
        ]);
    }

    public function alerts(): JsonResponse
    {
        $lowStock = Product::where('is_service', false)
            ->whereColumn('stock_qty', '<=', 'reorder_level')
            ->orderBy('stock_qty')
            ->get();

        $expiring = Product::whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(45))
            ->orderBy('expiry_date')
            ->get();

        return response()->json([
            'low_stock' => $lowStock,
            'expiring_soon' => $expiring,
        ]);
    }
}
