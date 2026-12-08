<?php

namespace App\Console\Commands;

use App\Services\Sync\CentralToClientSyncService;
use App\Services\Sync\ClientToCentralSyncService;
use Illuminate\Console\Command;

class SyncPosDataCommand extends Command
{
    protected $signature = 'pos:sync {--direction=both : push|pull|both} {--limit=100 : Batch size for push}';

    protected $description = 'Synchronize local MySQL client POS data with the central PostgreSQL database';

    public function handle(
        ClientToCentralSyncService $pusher,
        CentralToClientSyncService $puller
    ): int {
        $direction = $this->option('direction');
        $limit = (int) $this->option('limit');

        if (in_array($direction, ['push', 'both'], true)) {
            $push = $pusher->pushPending($limit);
            $this->info(sprintf(
                '[PUSH MySQL -> PostgreSQL] status=%s received=%d applied=%d conflicts=%d (%dms)',
                $push['status'],
                $push['events_received'],
                $push['events_applied'],
                $push['conflicts_detected'],
                $push['duration_ms']
            ));
        }

        if (in_array($direction, ['pull', 'both'], true)) {
            $pull = $puller->pullUpdates();
            $this->info(sprintf(
                '[PULL PostgreSQL -> MySQL] status=%s pulled=%d (%dms)',
                $pull['status'],
                $pull['records_pulled'],
                $pull['duration_ms']
            ));
        }

        return self::SUCCESS;
    }
}
