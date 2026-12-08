<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncOutbox extends Model
{
    protected $connection = 'mysql_client';

    protected $table = 'sync_outbox';

    protected $fillable = [
        'event_uuid', 'branch_code', 'entity_type', 'entity_uuid',
        'operation', 'payload', 'payload_hash', 'status',
        'attempts', 'next_retry_at', 'synced_at', 'batch_uuid', 'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'next_retry_at' => 'datetime',
        'synced_at' => 'datetime',
    ];
}
