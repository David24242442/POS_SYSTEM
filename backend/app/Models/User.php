<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'name', 'username', 'email', 'password',
        'role', 'designation', 'assigned_shift', 'permissions', 'manager_pin', 'commission_rate', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token', 'manager_pin',
    ];

    protected $casts = [
        'permissions' => 'array',
        'commission_rate' => 'decimal:2',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
