<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StocktakeEntry;
use App\Models\StocktakeRound;
use App\Models\User;
use App\Services\AuditChainService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StocktakeController extends Controller
{
    public function __construct(
        private readonly SyncOutboxRecorder $outbox,
        private readonly AuditChainService $audit
    ) {}

    public function index(): JsonResponse
    {
        $rounds = StocktakeRound::with('entries')
            ->latest('id')
            ->limit(25)
            ->get();

        return response()->json(['rounds' => $rounds]);
    }

    public function storeRound(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'zone' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $branch = Branch::first();
        $actor = $this->resolveActor($request);

        $round = StocktakeRound::create([
            'branch_id' => $branch?->id ?? 1,
            'round_code' => 'STK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'zone' => trim($validated['zone']),
            'status' => 'open',
            'started_by' => $actor?->id,
            'started_by_name' => $actor?->name ?? 'Branch Staff',
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'message' => "Stocktake round {$round->round_code} opened for {$round->zone}.",
            'round' => $round->load('entries'),
        ], 201);
    }

    public function addEntry(Request $request, int $roundId): JsonResponse
    {
        $round = StocktakeRound::findOrFail($roundId);
        if ($round->status !== 'open') {
            return response()->json(['message' => 'This stocktake round is already submitted.'], 422);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80'],
            'counted_qty' => ['required', 'integer', 'min:0'],
            'zone' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $code = trim($validated['code']);
        $product = Product::where('sku', $code)
            ->orWhere('barcode', $code)
            ->orWhere('name', 'like', "%{$code}%")
            ->first();

        if (! $product) {
            return response()->json(['message' => "No product found matching SKU/Barcode '{$code}'."], 404);
        }

        $actor = $this->resolveActor($request);
        $systemQty = (int) $product->stock_qty;
        $countedQty = (int) $validated['counted_qty'];
        $variance = $countedQty - $systemQty;

        $entry = StocktakeEntry::updateOrCreate(
            [
                'stocktake_round_id' => $round->id,
                'product_id' => $product->id,
            ],
            [
                'sku' => $product->sku,
                'product_name' => $product->name,
                'system_qty' => $systemQty,
                'counted_qty' => $countedQty,
                'variance_qty' => $variance,
                'zone' => $validated['zone'] ?? $round->zone,
                'counted_by_name' => $actor?->name ?? 'Branch Staff',
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return response()->json([
            'message' => "Recorded {$product->name}: System {$systemQty}, Counted {$countedQty} (Variance {$variance}).",
            'entry' => $entry,
            'round' => $round->fresh('entries'),
        ], 201);
    }

    public function submitRound(Request $request, int $roundId): JsonResponse
    {
        $round = StocktakeRound::with('entries')->findOrFail($roundId);
        if ($round->entries->isEmpty()) {
            return response()->json(['message' => 'Scan or add at least one product before submitting for approval.'], 422);
        }

        $branch = Branch::find($round->branch_id) ?? Branch::first();
        $actor = $this->resolveActor($request);
        $totalItems = $round->entries->count();
        $netVariance = (int) $round->entries->sum('variance_qty');
        $mismatched = $round->entries->filter(fn ($e) => (int) $e->variance_qty !== 0)->count();

        $approval = DB::connection('mysql_client')->transaction(function () use (
            $round, $branch, $actor, $totalItems, $netVariance, $mismatched
        ) {
            $round->update([
                'status' => 'pending_approval',
                'submitted_at' => now(),
            ]);

            $approval = ApprovalRequest::create([
                'branch_id' => $branch?->id ?? 1,
                'entity_type' => 'inventory',
                'entity_id' => $round->entries->first()->product_id ?? $round->id,
                'reference_no' => $round->round_code,
                'title' => "Stocktake Round {$round->round_code} ({$round->zone} · {$totalItems} items)",
                'summary_json' => [
                    'round_code' => $round->round_code,
                    'zone' => $round->zone,
                    'items_counted' => $totalItems,
                    'items_with_variance' => $mismatched,
                    'net_variance_qty' => $netVariance,
                    'notes' => $round->notes ?? 'Physical stocktake submitted for manager verification.',
                ],
                'status' => 'pending',
                'submitted_by' => $actor?->id,
                'submitted_by_name' => $actor?->name ?? 'Branch Staff',
                'submitted_by_designation' => $actor?->designation ?: ucfirst($actor?->role ?? 'Staff'),
                'submitted_by_shift' => $actor?->assigned_shift ?: 'morning',
            ]);

            $this->audit->log($branch?->id ?? 1, 'stocktake.submit', 'stocktake_round', $round->round_code, [
                'zone' => $round->zone,
                'items_counted' => $totalItems,
                'net_variance' => $netVariance,
            ], $actor?->id, $actor?->name ?? 'Branch Staff');

            return $approval;
        });

        return response()->json([
            'message' => "Stocktake {$round->round_code} submitted to Manager Approval Queue.",
            'round' => $round->fresh('entries'),
            'approval' => $approval,
        ]);
    }

    /**
     * Bulk CSV/Excel Product Import & Stock Load (gates Head Office sync via Manager Approval).
     */
    public function bulkImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:create_or_update,stock_load'],
            'submit_for_approval' => ['nullable', 'boolean'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*.sku' => ['required', 'string', 'max:64'],
            'rows.*.name' => ['nullable', 'string', 'max:180'],
            'rows.*.barcode' => ['nullable', 'string', 'max:64'],
            'rows.*.category' => ['nullable', 'string', 'max:100'],
            'rows.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'rows.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'rows.*.stock_qty' => ['nullable', 'integer', 'min:0'],
            'rows.*.reorder_level' => ['nullable', 'integer', 'min:0'],
            'rows.*.batch_number' => ['nullable', 'string', 'max:64'],
            'rows.*.expiry_date' => ['nullable', 'string', 'max:20'],
        ]);

        $branch = Branch::first();
        $actor = $this->resolveActor($request);
        $submitForApproval = (bool) ($validated['submit_for_approval'] ?? true);
        $mode = $validated['mode'];

        $created = 0;
        $updated = 0;
        $firstProductId = null;

        DB::connection('mysql_client')->transaction(function () use (
            $validated, $branch, $actor, $submitForApproval, $mode, &$created, &$updated, &$firstProductId
        ) {
            foreach ($validated['rows'] as $row) {
                $sku = strtoupper(trim($row['sku']));
                $existing = Product::where('sku', $sku)->first();

                if ($mode === 'stock_load' && $existing) {
                    $delta = (int) ($row['stock_qty'] ?? 0);
                    $existing->update([
                        'stock_qty' => (int) $existing->stock_qty + $delta,
                        'cost_price' => isset($row['cost_price']) ? (float) $row['cost_price'] : $existing->cost_price,
                        'selling_price' => isset($row['selling_price']) ? (float) $row['selling_price'] : $existing->selling_price,
                        'approval_status' => $submitForApproval ? 'pending_approval' : 'approved',
                    ]);
                    $updated++;
                    $firstProductId ??= $existing->id;
                    continue;
                }

                $catId = null;
                if (! empty($row['category'])) {
                    $cat = Category::firstOrCreate(
                        ['branch_id' => $branch?->id ?? 1, 'slug' => Str::slug($row['category'])],
                        ['name' => trim($row['category']), 'color' => '#0D2137', 'sort_order' => 10]
                    );
                    $catId = $cat->id;
                }

                if ($existing) {
                    $existing->update([
                        'name' => trim($row['name'] ?? $existing->name),
                        'barcode' => $row['barcode'] ?? $existing->barcode,
                        'category_id' => $catId ?? $existing->category_id,
                        'cost_price' => isset($row['cost_price']) ? (float) $row['cost_price'] : $existing->cost_price,
                        'selling_price' => isset($row['selling_price']) ? (float) $row['selling_price'] : $existing->selling_price,
                        'stock_qty' => isset($row['stock_qty']) ? (int) $row['stock_qty'] : $existing->stock_qty,
                        'reorder_level' => isset($row['reorder_level']) ? (int) $row['reorder_level'] : $existing->reorder_level,
                        'batch_number' => $row['batch_number'] ?? $existing->batch_number,
                        'expiry_date' => ! empty($row['expiry_date']) ? $row['expiry_date'] : $existing->expiry_date,
                        'approval_status' => $submitForApproval ? 'pending_approval' : 'approved',
                    ]);
                    $updated++;
                    $firstProductId ??= $existing->id;
                } else {
                    $prod = Product::create([
                        'branch_id' => $branch?->id ?? 1,
                        'category_id' => $catId,
                        'sku' => $sku,
                        'barcode' => $row['barcode'] ?? $sku,
                        'name' => trim($row['name'] ?? $sku),
                        'cost_price' => (float) ($row['cost_price'] ?? 0),
                        'selling_price' => (float) ($row['selling_price'] ?? 0),
                        'stock_qty' => (int) ($row['stock_qty'] ?? 0),
                        'reorder_level' => (int) ($row['reorder_level'] ?? 10),
                        'batch_number' => $row['batch_number'] ?? null,
                        'expiry_date' => ! empty($row['expiry_date']) ? $row['expiry_date'] : null,
                        'approval_status' => $submitForApproval ? 'pending_approval' : 'approved',
                        'submitted_by' => $actor?->id,
                    ]);
                    $created++;
                    $firstProductId ??= $prod->id;
                }
            }

            if ($submitForApproval && ($created + $updated) > 0) {
                $batchRef = 'IMP-'.now()->format('Ymd-His');
                ApprovalRequest::create([
                    'branch_id' => $branch?->id ?? 1,
                    'entity_type' => 'inventory',
                    'entity_id' => $firstProductId ?? 1,
                    'reference_no' => $batchRef,
                    'title' => "Bulk Import: {$created} new, {$updated} updated items",
                    'summary_json' => [
                        'batch_ref' => $batchRef,
                        'mode' => $mode === 'stock_load' ? 'Stock Load' : 'Catalog Import',
                        'created_count' => $created,
                        'updated_count' => $updated,
                        'total_rows' => $created + $updated,
                        'notes' => 'Bulk CSV/Excel import submitted for manager verification.',
                    ],
                    'status' => 'pending',
                    'submitted_by' => $actor?->id,
                    'submitted_by_name' => $actor?->name ?? 'Branch Staff',
                    'submitted_by_designation' => $actor?->designation ?: ucfirst($actor?->role ?? 'Staff'),
                    'submitted_by_shift' => $actor?->assigned_shift ?: 'morning',
                ]);
            }
        });

        return response()->json([
            'message' => "Bulk import complete: {$created} created, {$updated} updated".($submitForApproval ? ' (sent to Manager Approval Queue).' : '.'),
            'created' => $created,
            'updated' => $updated,
        ], 201);
    }

    private function resolveActor(Request $request): ?User
    {
        if ($request->user()) {
            return $request->user();
        }
        $id = $request->header('X-Adom-User-Id');
        if ($id && is_numeric($id)) {
            $u = User::find((int) $id);
            if ($u) {
                return $u;
            }
        }
        $email = trim((string) $request->header('X-Adom-User-Email', ''));
        if ($email !== '') {
            $u = User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
            if ($u) {
                return $u;
            }
        }

        return User::first();
    }
}
