<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsBroadcast extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = [
        'branch_id',
        'user_id',
        'sent_by_name',
        'audience',
        'message',
        'recipient_count',
        'status',
        'provider',
    ];
}
