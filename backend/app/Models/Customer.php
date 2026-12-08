<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'name', 'phone', 'email',
        'membership_tier', 'wallet_balance', 'credit_balance',
        'credit_limit', 'loyalty_points', 'total_spent', 'visits_count', 'version',
    ];

    protected $casts = [
        'wallet_balance' => 'decimal:2',
        'credit_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'total_spent' => 'decimal:2',
    ];

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class)->latest();
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class)->latest();
    }
}
