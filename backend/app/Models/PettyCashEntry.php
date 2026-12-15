<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PettyCashEntry extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = [
        'branch_id',
        'user_id',
        'requested_by_name',
        'category',
        'description',
        'amount',
        'entry_type',
        'status',
        'approved_by_name',
        'incurred_on',
    ];

    protected $casts = [
        'amount' => 'float',
        'incurred_on' => 'date:Y-m-d',
    ];
}
