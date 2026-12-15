<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        if (! Schema::connection($this->connection)->hasTable('stocktake_rounds')) {
            Schema::connection($this->connection)->create('stocktake_rounds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->string('round_code', 48)->unique();
                $table->string('zone', 80)->default('Main Floor');
                $table->string('status', 24)->default('open'); // open, pending_approval, approved, rejected
                $table->unsignedBigInteger('started_by')->nullable();
                $table->string('started_by_name', 120)->default('Branch Staff');
                $table->text('notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::connection($this->connection)->hasTable('stocktake_entries')) {
            Schema::connection($this->connection)->create('stocktake_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('stocktake_round_id')->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('sku', 64)->index();
                $table->string('product_name', 180);
                $table->integer('system_qty')->default(0);
                $table->integer('counted_qty')->default(0);
                $table->integer('variance_qty')->default(0);
                $table->string('zone', 80)->default('Main Floor');
                $table->string('counted_by_name', 120)->default('Branch Staff');
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::connection($this->connection)->hasTable('payroll_records')) {
            Schema::connection($this->connection)->create('payroll_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('employee_name', 120);
                $table->string('designation', 100)->nullable();
                $table->string('pay_period', 16)->index(); // YYYY-MM
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('overtime_hours', 8, 2)->default(0);
                $table->decimal('overtime_rate', 10, 2)->default(0);
                $table->decimal('overtime_pay', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('net_pay', 12, 2)->default(0);
                $table->string('status', 20)->default('draft'); // draft, paid
                $table->timestamp('paid_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::connection($this->connection)->hasTable('petty_cash_entries')) {
            Schema::connection($this->connection)->create('petty_cash_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('requested_by_name', 120)->default('Branch Staff');
                $table->string('category', 64)->default('Supplies');
                $table->string('description', 255);
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('entry_type', 24)->default('disbursement'); // disbursement, float_topup
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->string('approved_by_name', 120)->nullable();
                $table->date('incurred_on');
                $table->timestamps();
            });
        }

        if (! Schema::connection($this->connection)->hasTable('sms_broadcasts')) {
            Schema::connection($this->connection)->create('sms_broadcasts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('sent_by_name', 120)->default('Branch Staff');
                $table->string('audience', 32)->default('all'); // all, vip, gold, credit_due
                $table->text('message');
                $table->unsignedInteger('recipient_count')->default(0);
                $table->string('status', 24)->default('sent');
                $table->string('provider', 40)->default('Signature SMS Gateway');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('sms_broadcasts');
        Schema::connection($this->connection)->dropIfExists('petty_cash_entries');
        Schema::connection($this->connection)->dropIfExists('payroll_records');
        Schema::connection($this->connection)->dropIfExists('stocktake_entries');
        Schema::connection($this->connection)->dropIfExists('stocktake_rounds');
    }
};
