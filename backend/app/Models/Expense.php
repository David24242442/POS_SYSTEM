<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'user_id', 'category',
        'title', 'amount', 'payment_method', 'incurred_on', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'incurred_on' => 'date:Y-m-d',
    ];
}
