<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'pgsql_central';

    public function up(): void
    {
        Schema::connection($this->connection)->create('central_suppliers', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->decimal('balance_owed', 12, 2)->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_purchases', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('po_number', 48)->unique();
            $table->string('supplier_name');
            $table->string('status', 24)->default('ordered');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->jsonb('items_json');
            $table->timestampTz('received_at')->nullable();
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_stock_transfers', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('transfer_no', 48)->unique();
            $table->string('from_branch_code', 32)->index();
            $table->string('to_branch_code', 32)->index();
            $table->string('status', 24)->default('in_transit');
            $table->jsonb('items_json');
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampTz('received_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('central_stock_transfers');
        Schema::connection($this->connection)->dropIfExists('central_purchases');
        Schema::connection($this->connection)->dropIfExists('central_suppliers');
    }
};
