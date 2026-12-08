<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Suppliers & Purchase Orders (from SimplePOS procurement workflow)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->text('address')->nullable();
            $table->decimal('balance_owed', 12, 2)->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('purchases', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->string('po_number', 48)->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('ordered'); // draft, ordered, received, cancelled
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name');
            $table->string('sku', 80);
            $table->integer('quantity');
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Multi-Branch Stock Transfers (from SimplePOS Traspaso module)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->string('transfer_no', 48)->unique();
            $table->foreignId('from_branch_id')->constrained('branches');
            $table->foreignId('to_branch_id')->constrained('branches');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('in_transit'); // pending, in_transit, received, cancelled
            $table->text('notes')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name');
            $table->string('sku', 80);
            $table->integer('quantity');
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Held / Parked Carts (from Posnic offline till & laravel-easy-pos user_cart)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('held_carts', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('reference_label', 80);
            $table->json('items_json');
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('estimated_total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | Key-Value Store Settings (from laravel-easy-pos settings table)
        |--------------------------------------------------------------------------
        */
        Schema::connection($this->connection)->create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('key', 80);
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['branch_id', 'key']);
        });

        // Allow custom service line items in sale_items (product_id nullable)
        Schema::connection($this->connection)->table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('settings');
        Schema::connection($this->connection)->dropIfExists('held_carts');
        Schema::connection($this->connection)->dropIfExists('stock_transfer_items');
        Schema::connection($this->connection)->dropIfExists('stock_transfers');
        Schema::connection($this->connection)->dropIfExists('purchase_items');
        Schema::connection($this->connection)->dropIfExists('purchases');
        Schema::connection($this->connection)->dropIfExists('suppliers');
    }
};
