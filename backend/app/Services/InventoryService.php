<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryService
{
    public function __construct(
        private readonly SyncOutboxRecorder $outbox
    ) {}

    /**
     * Atomically adjust stock on MySQL client and record both StockMovement and SyncOutbox event.
     */
    public function moveStock(
        Product $product,
        int $quantityDelta,
        string $type,
        ?ProductVariant $variant = null,
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): StockMovement {
        return DB::connection('mysql_client')->transaction(function () use (
            $product, $quantityDelta, $type, $variant, $referenceType, $referenceId, $userId, $notes
        ) {
            if ($variant) {
                $variant->refresh();
                $before = $variant->stock_qty;
                $after = max(0, $before + $quantityDelta);
                $variant->update([
                    'stock_qty' => $after,
                    'version' => $variant->version + 1,
                ]);
                // Keep parent aggregate stock in sync
                $parentBefore = $product->stock_qty;
                $parentAfter = max(0, $parentBefore + $quantityDelta);
                $product->update([
                    'stock_qty' => $parentAfter,
                    'version' => $product->version + 1,
                ]);
            } else {
                $product->refresh();
                $before = $product->stock_qty;
                $after = max(0, $before + $quantityDelta);
                $product->update([
                    'stock_qty' => $after,
                    'version' => $product->version + 1,
                ]);
            }

            $movement = StockMovement::create([
                'branch_id' => $product->branch_id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity_delta' => $quantityDelta,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'batch_number' => $product->batch_number,
                'notes' => $notes,
            ]);

            $this->outbox->record('stock_movement', $movement->sync_uuid, 'append', [
                'product_uuid' => $product->sync_uuid,
                'type' => $movement->type,
                'quantity_delta' => $movement->quantity_delta,
                'stock_before' => $movement->stock_before,
                'stock_after' => $movement->stock_after,
                'reference_id' => $movement->reference_id,
                'notes' => $movement->notes,
                'recorded_at' => $movement->created_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);

            $this->outbox->record('product', $product->sync_uuid, 'upsert', [
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'category_name' => $product->category?->name,
                'name' => $product->name,
                'unit' => $product->unit,
                'cost_price' => (float) $product->cost_price,
                'selling_price' => (float) $product->selling_price,
                'stock_qty' => $product->stock_qty,
                'reorder_level' => $product->reorder_level,
                'batch_number' => $product->batch_number,
                'expiry_date' => $product->expiry_date?->format('Y-m-d'),
                'has_variants' => (bool) $product->has_variants,
                'is_active' => (bool) $product->is_active,
                'variants' => $product->variants()->get()->toArray(),
                'version' => $product->version,
                'updated_at' => $product->updated_at?->toIso8601String(),
            ]);

            return $movement;
        });
    }

    /**
     * Build Cartesian variant matrix (e.g., Colour x Size -> 9 SKUs in one call).
     *
     * @param array<string, array<int, string>> $options e.g. ["Colour" => ["Obsidian","Sand"], "Size" => ["S","M","L"]]
     */
    public function generateVariantMatrix(Product $product, array $options, ?int $defaultStock = 10): array
    {
        $combinations = [[]];
        foreach ($options as $attribute => $values) {
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($values as $value) {
                    $trimmed = trim((string) $value);
                    if ($trimmed === '') {
                        continue;
                    }
                    $next[] = array_merge($combo, [$attribute => $trimmed]);
                }
            }
            $combinations = $next;
        }

        $created = [];
        DB::connection('mysql_client')->transaction(function () use ($product, $combinations, $defaultStock, &$created) {
            foreach ($combinations as $attrs) {
                $label = implode(' / ', array_values($attrs));
                $suffix = Str::upper(Str::slug(implode('-', array_values($attrs)), '-'));
                $sku = $product->sku.'-'.$suffix;

                $variant = ProductVariant::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'label' => $label,
                        'attributes' => $attrs,
                        'cost_price' => $product->cost_price,
                        'selling_price' => $product->selling_price,
                        'stock_qty' => $defaultStock ?? 10,
                        'reorder_level' => max(2, (int) floor(($defaultStock ?? 10) / 3)),
                    ]
                );
                $created[] = $variant;
            }

            $totalStock = ProductVariant::where('product_id', $product->id)->sum('stock_qty');
            $product->update([
                'has_variants' => true,
                'stock_qty' => $totalStock,
                'version' => $product->version + 1,
            ]);
        });

        return $created;
    }
}
