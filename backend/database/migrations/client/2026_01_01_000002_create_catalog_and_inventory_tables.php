<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        Schema::connection($this->connection)->create('categories', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 80);
            $table->string('color', 24)->default('#10b981');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['branch_id', 'slug']);
        });

        Schema::connection($this->connection)->create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('sku', 64);
            $table->string('barcode', 64)->nullable()->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 24)->default('pcs');
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->integer('stock_qty')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->string('batch_number', 64)->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->boolean('has_variants')->default(false);
            $table->boolean('is_service')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['branch_id', 'sku']);
        });

        Schema::connection($this->connection)->create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku', 80)->unique();
            $table->string('barcode', 64)->nullable()->index();
            $table->string('label'); // e.g., "Obsidian / M"
            $table->json('attributes'); // {"Colour":"Obsidian","Size":"M"}
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2);
            $table->integer('stock_qty')->default(0);
            $table->integer('reorder_level')->default(5);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32); // sale, refund_reversal, restock, adjustment, transfer_in, transfer_out
            $table->integer('quantity_delta'); // negative on sale, positive on refund/restock
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->string('reference_type', 40)->nullable();
            $table->string('reference_id', 64)->nullable();
            $table->string('batch_number', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('stock_movements');
        Schema::connection($this->connection)->dropIfExists('product_variants');
        Schema::connection($this->connection)->dropIfExists('products');
        Schema::connection($this->connection)->dropIfExists('categories');
    }
};
