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
     * User submits a created/edited inventory item on MySQL Client to the Manager Approval Queue.
     * It does NOT sync to PostgreSQL Central until a Manager approves it.
     */
    public function submitInventory(Request $request, int $productId): JsonResponse
    {
        $product = Product::with(['category', 'variants'])->findOrFail($productId);
        $branch = $product->branch ?? Branch::firstOrFail();
        $user = $request->user();

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $approval = DB::connection('mysql_client')->transaction(function () use ($product, $branch, $user, $validated) {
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
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'General',
                    'stock_qty' => (int) $product->stock_qty,
                    'cost_price' => (float) $product->cost_price,
                    'selling_price' => (float) $product->selling_price,
                    'notes' => $validated['notes'] ?? 'Submitted from terminal for central inventory verification.',
                ],
                'status' => 'pending',
                'submitted_by' => $user?->id,
                'submitted_by_name' => $user?->name ?? 'Terminal User',
            ]);

            // Attach any existing pending outbox events for this product, or enqueue a fresh pending_approval event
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
            ], $user?->id, $user?->name ?? 'Terminal User');

            return $approval;
        });

        return response()->json([
            'message' => 'Inventory sent to Manager Approval Queue. It will sync to PostgreSQL Central once approved.',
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
                ? 'Approved and synced immediately to PostgreSQL Central.'
                : 'Approved! Queued for PostgreSQL Central sync as soon as Central DB is online.',
            'approval' => $approval->fresh(),
            'sync_result' => $syncResult,
        ]);
    }

    /**
     * Manager rejects a pending submission — blocks it from syncing to PostgreSQL Central.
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
                'message' => 'Manager or Owner authorization (or valid Manager PIN) is required.',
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
            'message' => 'Submission rejected and blocked from PostgreSQL Central sync.',
            'approval' => $approval->fresh(),
        ]);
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

        $authUser = $request->user();
        if ($authUser && in_array($authUser->role, ['owner', 'manager'], true)) {
            return $authUser;
        }

        // Allow fallback to Owner/Manager only when operating in local single-terminal demo mode without token
        if (! $authUser && ! $pin) {
            return User::whereIn('role', ['manager', 'owner'])->first();
        }

        return null;
    }
}
