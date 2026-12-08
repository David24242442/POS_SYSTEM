<?php

namespace App\Services\Sync;

use App\Models\Branch;
use App\Models\Central\CentralSyncBatch;
use App\Models\Product;
use App\Models\SyncCheckpoint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CentralToClientSyncService
{
    /**
     * Pull master updates (catalog pricing, branch settings) from PostgreSQL central down to MySQL client.
     */
    public function pullUpdates(): array
    {
        $startedAt = microtime(true);
        $branchCode = (string) config('pos.branch_code', 'BR-001');
        $batchUuid = (string) Str::uuid();
        $pulledCount = 0;

        try {
            $pg = DB::connection('pgsql_central');
            $checkpoint = SyncCheckpoint::on('mysql_client')->firstOrCreate(
                ['entity_type' => 'central_products'],
                ['last_pulled_at' => null, 'records_pulled' => 0]
            );

            $query = $pg->table('central_products')
                ->where('branch_code', $branchCode)
                ->orderBy('updated_at');

            if ($checkpoint->last_pulled_at) {
                $query->where('updated_at', '>', $checkpoint->last_pulled_at);
            }

            $centralProducts = $query->limit(200)->get();
            $branch = Branch::on('mysql_client')->where('code', $branchCode)->first();

            if ($branch && $centralProducts->isNotEmpty()) {
                DB::connection('mysql_client')->transaction(function () use ($centralProducts, $branch, &$pulledCount) {
                    foreach ($centralProducts as $cp) {
                        $local = Product::on('mysql_client')
                            ->where('sync_uuid', $cp->sync_uuid)
                            ->first();

                        // Only apply central update if central version is newer than client version
                        if ($local && (int) $cp->version <= (int) $local->version) {
                            continue;
                        }

                        Product::on('mysql_client')->updateOrCreate(
                            ['sync_uuid' => $cp->sync_uuid],
                            [
                                'branch_id' => $branch->id,
                                'sku' => $cp->sku,
                                'barcode' => $cp->barcode,
                                'name' => $cp->name,
                                'unit' => $cp->unit,
                                'cost_price' => $cp->cost_price,
                                'selling_price' => $cp->selling_price,
                                'reorder_level' => $cp->reorder_level,
                                'batch_number' => $cp->batch_number,
                                'expiry_date' => $cp->expiry_date,
                                'is_active' => (bool) $cp->is_active,
                                'version' => (int) $cp->version,
                            ]
                        );
                        $pulledCount++;
                    }
                });
            }

            $checkpoint->update([
                'last_pulled_at' => now(),
                'last_batch_uuid' => $batchUuid,
                'records_pulled' => $checkpoint->records_pulled + $pulledCount,
            ]);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($pulledCount > 0) {
                CentralSyncBatch::create([
                    'batch_uuid' => $batchUuid,
                    'branch_code' => $branchCode,
                    'direction' => 'pull',
                    'events_received' => $centralProducts->count(),
                    'events_applied' => $pulledCount,
                    'conflicts_detected' => 0,
                    'checksum' => hash('sha256', $batchUuid.'|'.$pulledCount),
                    'status' => 'completed',
                    'duration_ms' => $durationMs,
                    'notes' => "PostgreSQL central -> MySQL client ({$branchCode}) catalog pull.",
                ]);
            }

            return [
                'batch_uuid' => $pulledCount > 0 ? $batchUuid : null,
                'direction' => 'pull',
                'records_pulled' => $pulledCount,
                'status' => $pulledCount > 0 ? 'completed' : 'up_to_date',
                'duration_ms' => $durationMs,
            ];
        } catch (Throwable $e) {
            return [
                'batch_uuid' => $batchUuid,
                'direction' => 'pull',
                'records_pulled' => 0,
                'status' => 'failed',
                'error' => $e->getMessage(),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }
    }
}
