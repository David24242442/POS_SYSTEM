<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        Schema::connection($this->connection)->create('floor_units', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('code', 24);
            $table->string('name', 64);
            $table->string('zone', 48)->default('Main Floor');
            $table->unsignedInteger('capacity')->default(4);
            $table->string('status', 24)->default('available'); // available, occupied, reserved, billing, cleaning
            $table->string('assigned_staff')->nullable();
            $table->decimal('current_bill', 12, 2)->default(0);
            $table->timestamp('occupied_since')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 64);
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 32)->default('cash');
            $table->date('incurred_on');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('shifts', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('opening_cash', 12, 2)->default(0);
            $table->decimal('expected_cash', 12, 2)->default(0);
            $table->decimal('closing_cash', 12, 2)->nullable();
            $table->decimal('variance', 12, 2)->nullable();
            $table->string('status', 24)->default('open'); // open, closed
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120)->default('System');
            $table->string('action', 64)->index();
            $table->string('entity_type', 48);
            $table->string('entity_id', 64)->nullable();
            $table->json('payload')->nullable();
            $table->string('prev_hash', 64);
            $table->string('entry_hash', 64)->unique();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Transactional Sync Outbox (MySQL Client -> PostgreSQL Central)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->string('branch_code', 32)->index();
            $table->string('entity_type', 48)->index(); // branch, product, variant, customer, sale, stock_movement, expense, audit_log
            $table->uuid('entity_uuid')->index();
            $table->string('operation', 24); // upsert, delete, append
            $table->json('payload');
            $table->string('payload_hash', 64);
            $table->string('status', 24)->default('pending')->index(); // pending, processing, synced, failed, conflict
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_retry_at')->nullable()->index();
            $table->timestamp('synced_at')->nullable();
            $table->string('batch_uuid', 36)->nullable()->index();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Pull Checkpoints (PostgreSQL Central -> MySQL Client)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('sync_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 48)->unique();
            $table->timestamp('last_pulled_at')->nullable();
            $table->string('last_batch_uuid', 36)->nullable();
            $table->unsignedInteger('records_pulled')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('sync_checkpoints');
        Schema::connection($this->connection)->dropIfExists('sync_outbox');
        Schema::connection($this->connection)->dropIfExists('audit_logs');
        Schema::connection($this->connection)->dropIfExists('shifts');
        Schema::connection($this->connection)->dropIfExists('expenses');
        Schema::connection($this->connection)->dropIfExists('floor_units');
    }
};
