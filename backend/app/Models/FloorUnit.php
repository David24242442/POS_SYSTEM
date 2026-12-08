<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class FloorUnit extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'code', 'name', 'zone', 'capacity',
        'status', 'assigned_staff', 'current_bill', 'occupied_since', 'version',
    ];

    protected $casts = [
        'current_bill' => 'decimal:2',
        'occupied_since' => 'datetime',
    ];
}
