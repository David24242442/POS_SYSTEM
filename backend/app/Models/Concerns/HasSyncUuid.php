<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasSyncUuid
{
    public static function bootHasSyncUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->sync_uuid)) {
                $model->sync_uuid = (string) Str::uuid();
            }
        });
    }
}
