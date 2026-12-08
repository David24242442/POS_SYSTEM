<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncCheckpoint extends Model
{
    protected $connection = 'mysql_client';

    protected $table = 'sync_checkpoints';

    protected $fillable = [
        'entity_type', 'last_pulled_at', 'last_batch_uuid', 'records_pulled',
    ];

    protected $casts = [
        'last_pulled_at' => 'datetime',
    ];
}
