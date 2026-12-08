<?php

namespace App\Services\Sync;

use App\Models\SyncOutbox;
use Illuminate\Support\Str;

class SyncOutboxRecorder
{
    /**
     * Enqueue a transactional outbox event on mysql_client.
     *
     * CRITICAL POLICY:
     * By default, records enter with approval_status = 'pending_approval' so NOTHING
     * syncs to the PostgreSQL Central database until a Manager verifies & approves it!
     */
    public function record(
        string $entityType,
        string $entityUuid,
        string $operation,
        array $payload,
        ?string $branchCode = null,
        string $approvalStatus = 'pending_approval',
        ?int $approvalRequestId = null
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
            'approval_status' => $approvalStatus,
            'approval_request_id' => $approvalRequestId,
            'attempts' => 0,
        ]);
    }
}
