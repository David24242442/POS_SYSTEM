<?php

namespace App\Providers;

use App\Services\AuditChainService;
use App\Services\CommandAssistantService;
use App\Services\EscPosReceiptService;
use App\Services\InventoryService;
use App\Services\SimplePdfGenerator;
use App\Services\Sync\CentralToClientSyncService;
use App\Services\Sync\ClientToCentralSyncService;
use App\Services\Sync\SyncConflictResolver;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SyncOutboxRecorder::class);
        $this->app->singleton(SyncConflictResolver::class);
        $this->app->singleton(AuditChainService::class);
        $this->app->singleton(InventoryService::class);
        $this->app->singleton(EscPosReceiptService::class);
        $this->app->singleton(SimplePdfGenerator::class);
        $this->app->singleton(ClientToCentralSyncService::class);
        $this->app->singleton(CentralToClientSyncService::class);
        $this->app->singleton(CommandAssistantService::class);
    }

    public function boot(): void
    {
        //
    }
}
