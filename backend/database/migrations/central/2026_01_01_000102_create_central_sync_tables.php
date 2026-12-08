<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'pgsql_central';

    public function up(): void
    {
        Schema::connection($this->connection)->create('central_sync_batches', function (Blueprint $table) {
            $table->uuid('batch_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('direction', 16); // push, pull
            $table->unsignedInteger('events_received')->default(0);
            $table->unsignedInteger('events_applied')->default(0);
            $table->unsignedInteger('conflicts_detected')->default(0);
            $table->string('checksum', 64);
            $table->string('status', 24)->default('completed'); // completed, partial, failed
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('notes')->nullable();
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_sync_conflicts', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_uuid')->index();
            $table->string('branch_code', 32)->index();
            $table->string('entity_type', 48);
            $table->uuid('entity_uuid');
            $table->string('resolution_strategy', 40); // central_wins, client_wins, append_only_merge
            $table->jsonb('client_payload');
            $table->jsonb('central_payload')->nullable();
            $table->boolean('is_resolved')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('central_sync_conflicts');
        Schema::connection($this->connection)->dropIfExists('central_sync_batches');
    }
};
