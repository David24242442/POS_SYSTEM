<?php

namespace App\Services\Sync;

use Carbon\Carbon;

class SyncConflictResolver
{
    /**
     * Resolve concurrent updates between MySQL client and PostgreSQL central.
     *
     * Rules:
     * - Financial / immutable logs (sale, stock_movement, audit_log, expense): append-only merge (never overwrite).
     * - Mutable master entities (product, customer, branch): version comparison, fallback to newest timestamp.
     *
     * @return array{winner: string, strategy: string, conflict: bool}
     */
    public function resolve(string $entityType, array $clientPayload, ?array $centralRecord): array
    {
        if ($centralRecord === null) {
            return [
                'winner' => 'client',
                'strategy' => 'fresh_insert',
                'conflict' => false,
            ];
        }

        if (in_array($entityType, ['sale', 'stock_movement', 'audit_log', 'expense'], true)) {
            return [
                'winner' => 'client',
                'strategy' => 'append_only_merge',
                'conflict' => false,
            ];
        }

        $clientVersion = (int) ($clientPayload['version'] ?? 1);
        $centralVersion = (int) ($centralRecord['version'] ?? 1);

        if ($clientVersion > $centralVersion) {
            return [
                'winner' => 'client',
                'strategy' => 'client_higher_version',
                'conflict' => false,
            ];
        }

        if ($centralVersion > $clientVersion) {
            return [
                'winner' => 'central',
                'strategy' => 'central_wins',
                'conflict' => true,
            ];
        }

        $clientUpdatedAt = isset($clientPayload['updated_at'])
            ? Carbon::parse($clientPayload['updated_at'])
            : now();
        $centralUpdatedAt = isset($centralRecord['source_updated_at'])
            ? Carbon::parse($centralRecord['source_updated_at'])
            : Carbon::parse($centralRecord['updated_at'] ?? now()->subMinute());

        if ($clientUpdatedAt->greaterThanOrEqualTo($centralUpdatedAt)) {
            return [
                'winner' => 'client',
                'strategy' => 'client_wins_lww',
                'conflict' => false,
            ];
        }

        return [
            'winner' => 'central',
            'strategy' => 'central_wins_lww',
            'conflict' => true,
        ];
    }
}
