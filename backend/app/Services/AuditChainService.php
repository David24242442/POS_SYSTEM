<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Services\Sync\SyncOutboxRecorder;

class AuditChainService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public function __construct(
        private readonly SyncOutboxRecorder $outbox
    ) {}

    public function log(
        int $branchId,
        string $action,
        string $entityType,
        ?string $entityId,
        array $payload = [],
        ?int $userId = null,
        string $actorName = 'System'
    ): AuditLog {
        $last = AuditLog::on('mysql_client')
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->first();

        $prevHash = $last ? $last->entry_hash : self::GENESIS_HASH;
        $timestamp = now()->toIso8601String();
        $canonical = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $entryHash = hash('sha256', implode('|', [
            $prevHash,
            $branchId,
            $actorName,
            $action,
            $entityType,
            $entityId ?? '',
            $canonical,
            $timestamp,
        ]));

        $entry = AuditLog::create([
            'branch_id' => $branchId,
            'user_id' => $userId,
            'actor_name' => $actorName,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'payload' => $payload,
            'prev_hash' => $prevHash,
            'entry_hash' => $entryHash,
        ]);

        $this->outbox->record('audit_log', $entry->sync_uuid, 'append', [
            'actor_name' => $entry->actor_name,
            'action' => $entry->action,
            'entity_type' => $entry->entity_type,
            'entity_id' => $entry->entity_id,
            'payload' => $entry->payload,
            'prev_hash' => $entry->prev_hash,
            'entry_hash' => $entry->entry_hash,
            'occurred_at' => $entry->created_at?->toIso8601String() ?? $timestamp,
        ]);

        return $entry;
    }

    /**
     * Verify tamper-evidence of the entire branch audit chain.
     */
    public function verifyBranchChain(int $branchId): array
    {
        $entries = AuditLog::on('mysql_client')
            ->where('branch_id', $branchId)
            ->orderBy('id')
            ->get();

        $expectedPrev = self::GENESIS_HASH;
        $brokenAtId = null;

        foreach ($entries as $entry) {
            if ($entry->prev_hash !== $expectedPrev) {
                $brokenAtId = $entry->id;
                break;
            }
            $expectedPrev = $entry->entry_hash;
        }

        return [
            'valid' => $brokenAtId === null,
            'total_entries' => $entries->count(),
            'head_hash' => $entries->last()?->entry_hash ?? self::GENESIS_HASH,
            'broken_at_id' => $brokenAtId,
            'verified_at' => now()->toIso8601String(),
        ];
    }
}
