<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Services\AuditChainService;
use App\Services\InventoryService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Multi-Branch & Stock Transfer controller (inspired by WorkTeam01/SimplePOS Sucursal & Traspaso modules).
 */
class TransferController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditChainService $audit,
        private readonly SyncOutboxRecorder $outbox
    ) {}

    public function branches(): JsonResponse
    {
        return response()->json([
            'branches' => Branch::withCount(['products', 'sales'])->orderBy('code')->get(),
        ]);
    }

    public function storeBranch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:mysql_client.branches,code'],
            'name' => ['required', 'string', 'max:255'],
            'vertical' => ['nullable', 'string', 'max:40'],
            'currency' => ['nullable', 'string', 'max:8'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = Branch::create([
            ...$validated,
            'vertical' => $validated['vertical'] ?? 'retail',
            'currency' => $validated['currency'] ?? 'USD',
            'tax_rate' => $validated['tax_rate'] ?? 8.5,
            'theme_preset' => 'zyra-purple',
        ]);

        $this->outbox->record('branch', $branch->sync_uuid, 'upsert', $branch->toArray(), $branch->code);

        return response()->json(['branch' => $branch], 201);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'transfers' => StockTransfer::with(['fromBranch:id,code,name', 'toBranch:id,code,name', 'items'])
                ->latest()
                ->limit(50)
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_branch_id' => ['required', 'integer', 'exists:mysql_client.branches,id'],
            'to_branch_id' => ['required', 'integer', 'exists:mysql_client.branches,id', 'different:from_branch_id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:mysql_client.products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        $transfer = DB::connection('mysql_client')->transaction(function () use ($validated, $user) {
            $transferNo = 'TRF-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4));
            $fromBranch = Branch::findOrFail($validated['from_branch_id']);
            $toBranch = Branch::findOrFail($validated['to_branch_id']);

            $transfer = StockTransfer::create([
                'transfer_no' => $transferNo,
                'from_branch_id' => $fromBranch->id,
                'to_branch_id' => $toBranch->id,
                'user_id' => $user?->id,
                'status' => 'in_transit',
                'notes' => $validated['notes'] ?? null,
                'shipped_at' => now(),
            ]);

            foreach ($validated['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => (int) $row['quantity'],
                ]);

                $this->inventory->moveStock(
                    $product,
                    -(int) $row['quantity'],
                    'transfer_out',
                    null,
                    'stock_transfer',
                    $transferNo,
                    $user?->id,
                    "Dispatched {$transferNo} to {$toBranch->code}"
                );
            }

            $transfer->load(['fromBranch', 'toBranch', 'items']);

            $this->outbox->record('stock_transfer', $transfer->sync_uuid, 'upsert', [
                'transfer_no' => $transfer->transfer_no,
                'from_branch_code' => $fromBranch->code,
                'to_branch_code' => $toBranch->code,
                'status' => 'in_transit',
                'items' => $transfer->items->toArray(),
                'shipped_at' => $transfer->shipped_at?->toIso8601String(),
            ], $fromBranch->code);

            $this->audit->log($fromBranch->id, 'transfer.dispatch', 'stock_transfer', $transferNo, [
                'to' => $toBranch->code,
                'items' => $transfer->items->count(),
            ], $user?->id, $user?->name ?? 'Manager');

            return $transfer;
        });

        return response()->json(['transfer' => $transfer], 201);
    }

    public function receive(Request $request, int $id): JsonResponse
    {
        $transfer = StockTransfer::with(['fromBranch', 'toBranch', 'items'])->findOrFail($id);
        if ($transfer->status === 'received') {
            return response()->json(['message' => 'Transfer already received.'], 422);
        }

        $user = $request->user();

        DB::connection('mysql_client')->transaction(function () use ($transfer, $user) {
            $transfer->update([
                'status' => 'received',
                'received_at' => now(),
            ]);

            // Ensure destination branch product exists or increment its stock
            foreach ($transfer->items as $item) {
                $destProduct = Product::where('branch_id', $transfer->to_branch_id)
                    ->where('sku', $item->sku)
                    ->first();

                if ($destProduct) {
                    $this->inventory->moveStock(
                        $destProduct,
                        +$item->quantity,
                        'transfer_in',
                        null,
                        'stock_transfer',
                        $transfer->transfer_no,
                        $user?->id,
                        "Received {$transfer->transfer_no} from {$transfer->fromBranch?->code}"
                    );
                }
            }

            $this->outbox->record('stock_transfer', $transfer->sync_uuid, 'upsert', [
                'transfer_no' => $transfer->transfer_no,
                'from_branch_code' => $transfer->fromBranch?->code,
                'to_branch_code' => $transfer->toBranch?->code,
                'status' => 'received',
                'items' => $transfer->items->toArray(),
                'shipped_at' => $transfer->shipped_at?->toIso8601String(),
                'received_at' => now()->toIso8601String(),
            ], $transfer->toBranch?->code);

            $this->audit->log($transfer->to_branch_id, 'transfer.receive', 'stock_transfer', $transfer->transfer_no, [
                'from' => $transfer->fromBranch?->code,
            ], $user?->id, $user?->name ?? 'Manager');
        });

        return response()->json([
            'message' => 'Stock transfer received and reconciled.',
            'transfer' => $transfer->fresh(['fromBranch', 'toBranch', 'items']),
        ]);
    }
}
