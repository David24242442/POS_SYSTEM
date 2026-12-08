<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class CentralSyncBatch extends Model
{
    protected $connection = 'pgsql_central';

    protected $table = 'central_sync_batches';

    protected $primaryKey = 'batch_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'batch_uuid', 'branch_code', 'direction', 'events_received',
        'events_applied', 'conflicts_detected', 'checksum', 'status',
        'duration_ms', 'notes',
    ];
}
