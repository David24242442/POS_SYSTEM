<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRequest extends Model
{
    use HasSyncUuid;

    protected $connection = 'mysql_client';

    protected $fillable = [
        'sync_uuid', 'branch_id', 'entity_type', 'entity_id', 'reference_no',
        'title', 'period_type', 'summary_json', 'status',
        'submitted_by', 'submitted_by_name', 'submitted_by_designation', 'submitted_by_shift',
        'reviewed_by', 'reviewed_by_name', 'review_notes', 'reviewed_at', 'synced_to_central',
    ];

    protected $casts = [
        'summary_json' => 'array',
        'reviewed_at' => 'datetime',
        'synced_to_central' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
