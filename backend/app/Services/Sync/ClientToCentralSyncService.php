<?php

namespace App\Services\Sync;

use App\Models\Central\CentralSyncBatch;
use App\Models\Central\CentralSyncConflict;
use App\Models\Sale;
use App\Models\SyncOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ClientToCentralSyncService
{
    public function __construct(
        private readonly SyncConflictResolver $conflictResolver
    ) {}

    /**
     * Push pending outbox events from MySQL client database into PostgreSQL central database.
     */
    public function pushPending(?int $limit = null): array
    {
        $startedAt = microtime(true);
        $batchSize = $limit ?? (int) config('pos.sync.batch_size', 100);
        $branchCode = (string) config('pos.branch_code', 'BR-001');
        $batchUuid = (string) Str::uuid();

        // STRICT CENTRAL POLICY: Only Manager-approved records may sync to PostgreSQL Central!
        $events = SyncOutbox::on('mysql_client')
            ->where('approval_status', 'approved')
            ->whereIn('status', ['pending', 'failed'])
            ->where(function ($q) {
                $q->whereNull('next_retry_at')
                    ->orWhere('next_retry_at', '<=', now());
            })
            ->where('attempts', '<', (int) config('pos.sync.max_retries', 5))
            ->orderBy('id')
            ->limit($batchSize)
            ->get();

        if ($events->isEmpty()) {
            return [
                'batch_uuid' => null,
                'direction' => 'push',
                'events_received' => 0,
                'events_applied' => 0,
                'conflicts_detected' => 0,
                'status' => 'idle',
                'duration_ms' => 0,
            ];
        }

        $applied = 0;
        $conflicts = 0;
        $hashes = [];

        try {
            DB::connection('pgsql_central')->beginTransaction();

            foreach ($events as $event) {
                $hashes[] = $event->payload_hash;
                $result = $this->applyEventToCentral($event, $batchUuid);

                if ($result['conflict']) {
                    $conflicts++;
                }
                if ($result['applied']) {
                    $applied++;
                }
            }

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $batchChecksum = hash('sha256', implode('|', $hashes));

            CentralSyncBatch::create([
                'batch_uuid' => $batchUuid,
                'branch_code' => $branchCode,
                'direction' => 'push',
                'events_received' => $events->count(),
                'events_applied' => $applied,
                'conflicts_detected' => $conflicts,
                'checksum' => $batchChecksum,
                'status' => $conflicts > 0 ? 'partial' : 'completed',
                'duration_ms' => $durationMs,
                'notes' => "MySQL client ({$branchCode}) -> PostgreSQL central batch push.",
            ]);

            DB::connection('pgsql_central')->commit();

            // Mark outbox items synced on MySQL client
            $now = now();
            foreach ($events as $event) {
                $event->update([
                    'status' => 'synced',
                    'synced_at' => $now,
                    'batch_uuid' => $batchUuid,
                    'last_error' => null,
                ]);

                if ($event->entity_type === 'sale') {
                    Sale::on('mysql_client')
                        ->where('sync_uuid', $event->entity_uuid)
                        ->update([
                            'synced_to_central' => true,
                            'synced_at' => $now,
                        ]);
                }
            }

            return [
                'batch_uuid' => $batchUuid,
                'direction' => 'push',
                'events_received' => $events->count(),
                'events_applied' => $applied,
                'conflicts_detected' => $conflicts,
                'checksum' => $batchChecksum,
                'status' => $conflicts > 0 ? 'partial' : 'completed',
                'duration_ms' => $durationMs,
            ];
        } catch (Throwable $e) {
            if (DB::connection('pgsql_central')->transactionLevel() > 0) {
                DB::connection('pgsql_central')->rollBack();
            }

            $backoffs = config('pos.sync.retry_backoff_seconds', [30, 120, 300, 900, 3600]);
            foreach ($events as $event) {
                $nextAttempt = $event->attempts + 1;
                $delay = $backoffs[min($nextAttempt - 1, count($backoffs) - 1)];
                $event->update([
                    'status' => 'failed',
                    'attempts' => $nextAttempt,
                    'next_retry_at' => now()->addSeconds($delay),
                    'last_error' => Str::limit($e->getMessage(), 500),
                ]);
            }

            return [
                'batch_uuid' => $batchUuid,
                'direction' => 'push',
                'events_received' => $events->count(),
                'events_applied' => 0,
                'conflicts_detected' => 0,
                'status' => 'failed',
                'error' => $e->getMessage(),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }
    }

    private function applyEventToCentral(SyncOutbox $event, string $batchUuid): array
    {
        $pg = DB::connection('pgsql_central');
        $payload = $event->payload;
        $now = now();

        switch ($event->entity_type) {
            case 'branch':
                $existing = (array) ($pg->table('central_branches')->where('sync_uuid', $event->entity_uuid)->first() ?? []);
                $decision = $this->conflictResolver->resolve('branch', $payload, $existing ?: null);

                if ($decision['winner'] === 'central') {
                    $this->logConflict($batchUuid, $event, $decision['strategy'], $existing);
                    return ['applied' => false, 'conflict' => true];
                }

                $pg->table('central_branches')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'code' => $payload['code'],
                        'name' => $payload['name'],
                        'vertical' => $payload['vertical'] ?? 'retail',
                        'currency' => $payload['currency'] ?? 'USD',
                        'tax_rate' => $payload['tax_rate'] ?? 8.5,
                        'theme_preset' => $payload['theme_preset'] ?? 'emerald-market',
                        'is_active' => $payload['is_active'] ?? true,
                        'version' => $payload['version'] ?? 1,
                        'last_synced_at' => $now,
                        'updated_at' => $now,
                        'created_at' => $existing['created_at'] ?? $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'product':
                $existing = (array) ($pg->table('central_products')->where('sync_uuid', $event->entity_uuid)->first() ?? []);
                $decision = $this->conflictResolver->resolve('product', $payload, $existing ?: null);

                if ($decision['winner'] === 'central') {
                    $this->logConflict($batchUuid, $event, $decision['strategy'], $existing);
                    return ['applied' => false, 'conflict' => true];
                }

                $pg->table('central_products')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'sku' => $payload['sku'],
                        'barcode' => $payload['barcode'] ?? null,
                        'category_name' => $payload['category_name'] ?? null,
                        'name' => $payload['name'],
                        'unit' => $payload['unit'] ?? 'pcs',
                        'cost_price' => $payload['cost_price'] ?? 0,
                        'selling_price' => $payload['selling_price'],
                        'stock_qty' => $payload['stock_qty'] ?? 0,
                        'reorder_level' => $payload['reorder_level'] ?? 10,
                        'batch_number' => $payload['batch_number'] ?? null,
                        'expiry_date' => $payload['expiry_date'] ?? null,
                        'has_variants' => $payload['has_variants'] ?? false,
                        'is_active' => $payload['is_active'] ?? true,
                        'variants_snapshot' => json_encode($payload['variants'] ?? []),
                        'version' => $payload['version'] ?? 1,
                        'source_updated_at' => $payload['updated_at'] ?? $now,
                        'updated_at' => $now,
                        'created_at' => $existing['created_at'] ?? $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'customer':
                $existing = (array) ($pg->table('central_customers')->where('sync_uuid', $event->entity_uuid)->first() ?? []);
                $decision = $this->conflictResolver->resolve('customer', $payload, $existing ?: null);

                if ($decision['winner'] === 'central') {
                    $this->logConflict($batchUuid, $event, $decision['strategy'], $existing);
                    return ['applied' => false, 'conflict' => true];
                }

                $pg->table('central_customers')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'name' => $payload['name'],
                        'phone' => $payload['phone'] ?? null,
                        'email' => $payload['email'] ?? null,
                        'membership_tier' => $payload['membership_tier'] ?? 'standard',
                        'wallet_balance' => $payload['wallet_balance'] ?? 0,
                        'credit_balance' => $payload['credit_balance'] ?? 0,
                        'loyalty_points' => $payload['loyalty_points'] ?? 0,
                        'total_spent' => $payload['total_spent'] ?? 0,
                        'visits_count' => $payload['visits_count'] ?? 0,
                        'version' => $payload['version'] ?? 1,
                        'source_updated_at' => $payload['updated_at'] ?? $now,
                        'updated_at' => $now,
                        'created_at' => $existing['created_at'] ?? $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'sale':
                $pg->table('central_sales')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'invoice_no' => $payload['invoice_no'],
                        'customer_uuid' => $payload['customer_uuid'] ?? null,
                        'channel' => $payload['channel'] ?? 'pos',
                        'status' => $payload['status'] ?? 'completed',
                        'subtotal' => $payload['subtotal'],
                        'discount_amount' => $payload['discount_amount'] ?? 0,
                        'tax_amount' => $payload['tax_amount'] ?? 0,
                        'total_amount' => $payload['total_amount'],
                        'paid_amount' => $payload['paid_amount'] ?? 0,
                        'primary_payment_method' => $payload['primary_payment_method'] ?? 'cash',
                        'items_json' => json_encode($payload['items'] ?? []),
                        'payments_json' => json_encode($payload['payments'] ?? []),
                        'sold_at' => $payload['sold_at'] ?? $now,
                        'refunded_at' => $payload['refunded_at'] ?? null,
                        'updated_at' => $now,
                        'created_at' => $payload['created_at'] ?? $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'stock_movement':
                $pg->table('central_stock_movements')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'product_uuid' => $payload['product_uuid'],
                        'type' => $payload['type'],
                        'quantity_delta' => $payload['quantity_delta'],
                        'stock_before' => $payload['stock_before'],
                        'stock_after' => $payload['stock_after'],
                        'reference_id' => $payload['reference_id'] ?? null,
                        'notes' => $payload['notes'] ?? null,
                        'recorded_at' => $payload['recorded_at'] ?? $now,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'expense':
                $pg->table('central_expenses')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'category' => $payload['category'],
                        'title' => $payload['title'],
                        'amount' => $payload['amount'],
                        'payment_method' => $payload['payment_method'] ?? 'cash',
                        'incurred_on' => $payload['incurred_on'] ?? now()->toDateString(),
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'audit_log':
                $pg->table('central_audit_logs')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'actor_name' => $payload['actor_name'] ?? 'System',
                        'action' => $payload['action'],
                        'entity_type' => $payload['entity_type'],
                        'entity_id' => $payload['entity_id'] ?? null,
                        'payload' => json_encode($payload['payload'] ?? []),
                        'prev_hash' => $payload['prev_hash'],
                        'entry_hash' => $payload['entry_hash'],
                        'occurred_at' => $payload['occurred_at'] ?? $now,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'supplier':
                $pg->table('central_suppliers')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'name' => $payload['name'],
                        'contact_person' => $payload['contact_person'] ?? null,
                        'phone' => $payload['phone'] ?? null,
                        'email' => $payload['email'] ?? null,
                        'balance_owed' => $payload['balance_owed'] ?? 0,
                        'version' => $payload['version'] ?? 1,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'purchase':
                $pg->table('central_purchases')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'branch_code' => $event->branch_code,
                        'po_number' => $payload['po_number'],
                        'supplier_name' => $payload['supplier_name'] ?? 'Supplier',
                        'status' => $payload['status'] ?? 'ordered',
                        'total_amount' => $payload['total_amount'] ?? 0,
                        'items_json' => json_encode($payload['items'] ?? []),
                        'received_at' => $payload['received_at'] ?? null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            case 'stock_transfer':
                $pg->table('central_stock_transfers')->updateOrInsert(
                    ['sync_uuid' => $event->entity_uuid],
                    [
                        'transfer_no' => $payload['transfer_no'],
                        'from_branch_code' => $payload['from_branch_code'] ?? $event->branch_code,
                        'to_branch_code' => $payload['to_branch_code'] ?? 'BR-002',
                        'status' => $payload['status'] ?? 'in_transit',
                        'items_json' => json_encode($payload['items'] ?? []),
                        'shipped_at' => $payload['shipped_at'] ?? $now,
                        'received_at' => $payload['received_at'] ?? null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                return ['applied' => true, 'conflict' => false];

            default:
                return ['applied' => false, 'conflict' => false];
        }
    }

    private function logConflict(string $batchUuid, SyncOutbox $event, string $strategy, array $centralRecord): void
    {
        CentralSyncConflict::create([
            'batch_uuid' => $batchUuid,
            'branch_code' => $event->branch_code,
            'entity_type' => $event->entity_type,
            'entity_uuid' => $event->entity_uuid,
            'resolution_strategy' => $strategy,
            'client_payload' => $event->payload,
            'central_payload' => $centralRecord,
            'is_resolved' => true,
        ]);
    }
}
