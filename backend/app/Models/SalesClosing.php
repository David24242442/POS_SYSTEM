<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesClosing extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'closing_no', 'branch_id', 'period_type', 'period_start', 'period_end',
        'invoice_count', 'gross_sales', 'cash_total', 'card_total', 'mobile_total', 'khata_total',
        'counted_cash', 'cash_variance', 'status', 'submitted_by', 'approved_by',
        'approved_at', 'notes', 'synced_to_central',
    ];

    protected $casts = [
        'period_start' => 'date:Y-m-d',
        'period_end' => 'date:Y-m-d',
        'gross_sales' => 'decimal:2',
        'cash_total' => 'decimal:2',
        'card_total' => 'decimal:2',
        'mobile_total' => 'decimal:2',
        'khata_total' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'cash_variance' => 'decimal:2',
        'approved_at' => 'datetime',
        'synced_to_central' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'sales_closing_id');
    }
}
