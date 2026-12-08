<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        Schema::connection($this->connection)->create('customers', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 40)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('membership_tier', 24)->default('standard'); // standard, silver, gold, vip
            $table->decimal('wallet_balance', 12, 2)->default(0);
            $table->decimal('credit_balance', 12, 2)->default(0); // Khata / receivable amount owed by customer
            $table->decimal('credit_limit', 12, 2)->default(500);
            $table->unsignedInteger('loyalty_points')->default(0);
            $table->decimal('total_spent', 14, 2)->default(0);
            $table->unsignedInteger('visits_count')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('customer_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entry_type', 32); // credit_charge, credit_payment, wallet_topup, wallet_spend, refund_credit
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('payment_method', 32)->nullable();
            $table->string('reference_no', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('sales', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->string('invoice_no', 48)->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('floor_unit_id')->nullable();
            $table->string('channel', 24)->default('pos'); // pos, floor, express, online
            $table->string('status', 24)->default('completed'); // completed, refunded, voided, held
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->string('primary_payment_method', 32)->default('cash'); // cash, card, mobile, wallet, khata, split
            $table->text('notes')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reason')->nullable();
            $table->boolean('synced_to_central')->default(false)->index();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'created_at']);
        });

        Schema::connection($this->connection)->create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('sku', 80);
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->string('method', 32); // cash, card, mobile, wallet, khata
            $table->decimal('amount', 12, 2);
            $table->string('reference', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('sale_payments');
        Schema::connection($this->connection)->dropIfExists('sale_items');
        Schema::connection($this->connection)->dropIfExists('sales');
        Schema::connection($this->connection)->dropIfExists('customer_ledger_entries');
        Schema::connection($this->connection)->dropIfExists('customers');
    }
};
