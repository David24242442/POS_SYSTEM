<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'name', 'contact_person', 'phone',
        'email', 'tax_id', 'address', 'balance_owed', 'version',
    ];

    protected $casts = [
        'balance_owed' => 'decimal:2',
    ];

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->latest();
    }
}
