<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StocktakeRound extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = [
        'branch_id',
        'round_code',
        'zone',
        'status',
        'started_by',
        'started_by_name',
        'notes',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(StocktakeEntry::class);
    }
}
