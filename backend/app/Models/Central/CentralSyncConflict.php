<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class CentralSyncConflict extends Model
{
    protected $connection = 'pgsql_central';

    protected $table = 'central_sync_conflicts';

    protected $fillable = [
        'batch_uuid', 'branch_code', 'entity_type', 'entity_uuid',
        'resolution_strategy', 'client_payload', 'central_payload', 'is_resolved',
    ];

    protected $casts = [
        'client_payload' => 'array',
        'central_payload' => 'array',
        'is_resolved' => 'boolean',
    ];
}
