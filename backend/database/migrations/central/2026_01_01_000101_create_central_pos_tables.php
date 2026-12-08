<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'pgsql_central';

    public function up(): void
    {
        Schema::connection($this->connection)->create('central_branches', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('vertical', 40)->default('retail');
            $table->string('currency', 8)->default('USD');
            $table->decimal('tax_rate', 5, 2)->default(8.50);
            $table->string('theme_preset', 40)->default('emerald-market');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('last_synced_at')->nullable();
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_products', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('sku', 64)->index();
            $table->string('barcode', 64)->nullable()->index();
            $table->string('category_name', 100)->nullable();
            $table->string('name');
            $table->string('unit', 24)->default('pcs');
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2);
            $table->integer('stock_qty')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->string('batch_number', 64)->nullable();
            $table->date('expiry_date')->nullable();
            $table->boolean('has_variants')->default(false);
            $table->boolean('is_active')->default(true);
            $table->jsonb('variants_snapshot')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('source_updated_at')->nullable();
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_customers', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('name');
            $table->string('phone', 40)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('membership_tier', 24)->default('standard');
            $table->decimal('wallet_balance', 12, 2)->default(0);
            $table->decimal('credit_balance', 12, 2)->default(0);
            $table->unsignedInteger('loyalty_points')->default(0);
            $table->decimal('total_spent', 14, 2)->default(0);
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('source_updated_at')->nullable();
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_sales', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('invoice_no', 48)->unique();
            $table->uuid('customer_uuid')->nullable()->index();
            $table->string('channel', 24)->default('pos');
            $table->string('status', 24)->default('completed');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('primary_payment_method', 32)->default('cash');
            $table->jsonb('items_json');
            $table->jsonb('payments_json');
            $table->timestampTz('sold_at');
            $table->timestampTz('refunded_at')->nullable();
            $table->timestampsTz();
            $table->index(['branch_code', 'sold_at']);
        });

        Schema::connection($this->connection)->create('central_stock_movements', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->uuid('product_uuid')->index();
            $table->string('type', 32);
            $table->integer('quantity_delta');
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->string('reference_id', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('recorded_at');
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_expenses', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('category', 64);
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 32)->default('cash');
            $table->date('incurred_on');
            $table->timestampsTz();
        });

        Schema::connection($this->connection)->create('central_audit_logs', function (Blueprint $table) {
            $table->uuid('sync_uuid')->primary();
            $table->string('branch_code', 32)->index();
            $table->string('actor_name', 120);
            $table->string('action', 64)->index();
            $table->string('entity_type', 48);
            $table->string('entity_id', 64)->nullable();
            $table->jsonb('payload')->nullable();
            $table->string('prev_hash', 64);
            $table->string('entry_hash', 64)->unique();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('central_audit_logs');
        Schema::connection($this->connection)->dropIfExists('central_expenses');
        Schema::connection($this->connection)->dropIfExists('central_stock_movements');
        Schema::connection($this->connection)->dropIfExists('central_sales');
        Schema::connection($this->connection)->dropIfExists('central_customers');
        Schema::connection($this->connection)->dropIfExists('central_products');
        Schema::connection($this->connection)->dropIfExists('central_branches');
    }
};
