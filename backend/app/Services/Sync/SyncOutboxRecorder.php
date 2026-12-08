<?php

namespace App\Services\Sync;

use App\Models\SyncOutbox;
use Illuminate\Support\Str;

class SyncOutboxRecorder
{
    /**
     * Enqueue a transactional outbox event on mysql_client to be pushed to pgsql_central.
     * Always call this inside the same mysql_client DB transaction as the source write.
     */
    public function record(
        string $entityType,
        string $entityUuid,
        string $operation,
        array $payload,
        ?string $branchCode = null
    ): SyncOutbox {
        $branchCode = $branchCode ?? config('pos.branch_code', 'BR-001');
        $canonicalJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $payloadHash = hash('sha256', $entityType.'|'.$entityUuid.'|'.$operation.'|'.$canonicalJson);

        return SyncOutbox::create([
            'event_uuid' => (string) Str::uuid(),
            'branch_code' => $branchCode,
            'entity_type' => $entityType,
            'entity_uuid' => $entityUuid,
            'operation' => $operation,
            'payload' => $payload,
            'payload_hash' => $payloadHash,
            'status' => 'pending',
            'attempts' => 0,
        ]);
    }
}
