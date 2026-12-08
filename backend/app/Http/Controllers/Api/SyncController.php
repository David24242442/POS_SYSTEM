<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralSyncBatch;
use App\Models\Central\CentralSyncConflict;
use App\Models\SyncCheckpoint;
use App\Models\SyncOutbox;
use App\Services\Sync\CentralToClientSyncService;
use App\Services\Sync\ClientToCentralSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncController extends Controller
{
    public function __construct(
        private readonly ClientToCentralSyncService $pusher,
        private readonly CentralToClientSyncService $puller
    ) {}

    public function health(): JsonResponse
    {
        $mysqlOk = false;
        $pgsqlOk = false;
        $mysqlError = null;
        $pgsqlError = null;

        try {
            DB::connection('mysql_client')->select('SELECT 1');
            $mysqlOk = true;
        } catch (Throwable $e) {
            $mysqlError = $e->getMessage();
        }

        try {
            DB::connection('pgsql_central')->select('SELECT 1');
            $pgsqlOk = true;
        } catch (Throwable $e) {
            $pgsqlError = $e->getMessage();
        }

        return response()->json([
            'status' => ($mysqlOk && $pgsqlOk) ? 'healthy' : ($mysqlOk ? 'degraded_offline_mode' : 'error'),
            'databases' => [
                'client_mysql' => [
                    'connection' => 'mysql_client',
                    'driver' => 'MySQL 8',
                    'connected' => $mysqlOk,
                    'error' => $mysqlError,
                ],
                'central_postgresql' => [
                    'connection' => 'pgsql_central',
                    'driver' => 'PostgreSQL 16',
                    'connected' => $pgsqlOk,
                    'error' => $pgsqlError,
                ],
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function status(): JsonResponse
    {
        $health = $this->health()->getData(true);

        $centralTotals = null;
        if ($health['databases']['central_postgresql']['connected']) {
            $pg = DB::connection('pgsql_central');
            $centralTotals = [
                'branches' => $pg->table('central_branches')->count(),
                'products' => $pg->table('central_products')->count(),
                'sales' => $pg->table('central_sales')->count(),
                'customers' => $pg->table('central_customers')->count(),
                'audit_logs' => $pg->table('central_audit_logs')->count(),
            ];
        }

        return response()->json([
            'branch_code' => config('pos.branch_code'),
            'sync_enabled' => config('pos.sync.enabled'),
            'databases' => $health['databases'],
            'outbox' => [
                'pending' => SyncOutbox::where('status', 'pending')->count(),
                'awaiting_manager_approval' => SyncOutbox::where('status', 'pending')->where('approval_status', 'pending_approval')->count(),
                'approved_ready' => SyncOutbox::whereIn('status', ['pending', 'failed'])->where('approval_status', 'approved')->count(),
                'rejected' => SyncOutbox::where('approval_status', 'rejected')->count(),
                'failed' => SyncOutbox::where('status', 'failed')->count(),
                'synced' => SyncOutbox::where('status', 'synced')->count(),
                'last_synced_at' => SyncOutbox::where('status', 'synced')->max('synced_at'),
            ],
            'checkpoints' => SyncCheckpoint::all(),
            'central_totals' => $centralTotals,
        ]);
    }

    public function outbox(): JsonResponse
    {
        return response()->json([
            'events' => SyncOutbox::latest('id')->limit(80)->get(),
        ]);
    }

    public function batches(): JsonResponse
    {
        try {
            $batches = CentralSyncBatch::latest()->limit(30)->get();
            return response()->json(['batches' => $batches]);
        } catch (Throwable $e) {
            return response()->json([
                'batches' => [],
                'warning' => 'Central PostgreSQL unreachable: '.$e->getMessage(),
            ]);
        }
    }

    public function conflicts(): JsonResponse
    {
        try {
            $conflicts = CentralSyncConflict::latest()->limit(30)->get();
            return response()->json(['conflicts' => $conflicts]);
        } catch (Throwable $e) {
            return response()->json([
                'conflicts' => [],
                'warning' => 'Central PostgreSQL unreachable: '.$e->getMessage(),
            ]);
        }
    }

    public function push(): JsonResponse
    {
        return response()->json($this->pusher->pushPending());
    }

    public function pull(): JsonResponse
    {
        return response()->json($this->puller->pullUpdates());
    }

    public function runBidirectional(): JsonResponse
    {
        $push = $this->pusher->pushPending();
        $pull = $this->puller->pullUpdates();

        return response()->json([
            'push' => $push,
            'pull' => $pull,
            'completed_at' => now()->toIso8601String(),
        ]);
    }
}
