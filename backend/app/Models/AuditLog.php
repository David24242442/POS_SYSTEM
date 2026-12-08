<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'user_id', 'actor_name', 'action',
        'entity_type', 'entity_id', 'payload', 'prev_hash', 'entry_hash',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
