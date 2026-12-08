<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeldCart extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'user_id', 'customer_id',
        'reference_label', 'items_json', 'discount_amount', 'estimated_total', 'notes',
    ];

    protected $casts = [
        'items_json' => 'array',
        'discount_amount' => 'decimal:2',
        'estimated_total' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
