<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StocktakeEntry extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = [
        'stocktake_round_id',
        'product_id',
        'sku',
        'product_name',
        'system_qty',
        'counted_qty',
        'variance_qty',
        'zone',
        'counted_by_name',
        'notes',
    ];

    public function round(): BelongsTo
    {
        return $this->belongsTo(StocktakeRound::class, 'stocktake_round_id');
    }
}
