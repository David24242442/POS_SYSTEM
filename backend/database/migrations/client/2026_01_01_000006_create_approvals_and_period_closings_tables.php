<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        // 1. Add Manager Approval Gate columns to sync_outbox (NOTHING syncs to PostgreSQL without approval_status = 'approved')
        Schema::connection($this->connection)->table('sync_outbox', function (Blueprint $table) {
            $table->string('approval_status', 24)->default('pending_approval')->after('status')->index(); // draft, pending_approval, approved, rejected
            $table->unsignedBigInteger('approval_request_id')->nullable()->after('approval_status')->index();
            $table->unsignedBigInteger('approved_by')->nullable()->after('approval_request_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        // 2. Add approval status to products (Draft -> Pending Manager Approval -> Approved & Synced to Central)
        Schema::connection($this->connection)->table('products', function (Blueprint $table) {
            $table->string('approval_status', 24)->default('draft')->after('is_active')->index();
            $table->unsignedBigInteger('submitted_by')->nullable()->after('approval_status');
            $table->unsignedBigInteger('approved_by')->nullable()->after('submitted_by');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        // 3. Add period closing & approval status to sales (Unsumbitted -> Pending Closing Approval -> Approved & Synced to Central)
        Schema::connection($this->connection)->table('sales', function (Blueprint $table) {
            $table->string('approval_status', 24)->default('unsubmitted')->after('status')->index();
            $table->unsignedBigInteger('sales_closing_id')->nullable()->after('approval_status')->index();
            $table->unsignedBigInteger('approved_by')->nullable()->after('sales_closing_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        // 4. Sales Period Closings (End of Day / End of Week / End of Month / End of Year)
        Schema::connection($this->connection)->create('sales_closings', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->string('closing_no', 48)->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('period_type', 16)->index(); // eod, eow, eom, eoy
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('invoice_count')->default(0);
            $table->decimal('gross_sales', 14, 2)->default(0);
            $table->decimal('cash_total', 14, 2)->default(0);
            $table->decimal('card_total', 14, 2)->default(0);
            $table->decimal('mobile_total', 14, 2)->default(0);
            $table->decimal('khata_total', 14, 2)->default(0);
            $table->decimal('counted_cash', 14, 2)->default(0);
            $table->decimal('cash_variance', 14, 2)->default(0);
            $table->string('status', 24)->default('pending_approval')->index(); // pending_approval, approved, rejected
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('synced_to_central')->default(false);
            $table->timestamps();
        });

        // 5. Centralized Manager Approval Queue (gates ALL MySQL -> PostgreSQL Central syncs)
        Schema::connection($this->connection)->create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('sync_uuid')->unique();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('entity_type', 32)->index(); // inventory, sales_closing, purchase, stock_transfer, expense
            $table->unsignedBigInteger('entity_id');
            $table->string('reference_no', 64);
            $table->string('title');
            $table->string('period_type', 16)->nullable(); // eod, eow, eom, eoy (for sales closings)
            $table->json('summary_json')->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submitted_by_name', 120)->default('Cashier');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewed_by_name', 120)->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('synced_to_central')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('approval_requests');
        Schema::connection($this->connection)->dropIfExists('sales_closings');
    }
};
