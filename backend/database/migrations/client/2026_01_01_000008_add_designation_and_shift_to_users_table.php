<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        Schema::connection($this->connection)->table('users', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('users', 'designation')) {
                $table->string('designation', 120)->nullable()->after('role');
            }
            if (! Schema::connection($this->connection)->hasColumn('users', 'assigned_shift')) {
                $table->string('assigned_shift', 40)->default('morning')->after('designation'); // morning, afternoon, full_day
            }
        });

        Schema::connection($this->connection)->table('approval_requests', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('approval_requests', 'submitted_by_designation')) {
                $table->string('submitted_by_designation', 120)->nullable()->after('submitted_by_name');
            }
            if (! Schema::connection($this->connection)->hasColumn('approval_requests', 'submitted_by_shift')) {
                $table->string('submitted_by_shift', 40)->nullable()->after('submitted_by_designation');
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('users', function (Blueprint $table) {
            if (Schema::connection($this->connection)->hasColumn('users', 'assigned_shift')) {
                $table->dropColumn('assigned_shift');
            }
            if (Schema::connection($this->connection)->hasColumn('users', 'designation')) {
                $table->dropColumn('designation');
            }
        });

        Schema::connection($this->connection)->table('approval_requests', function (Blueprint $table) {
            if (Schema::connection($this->connection)->hasColumn('approval_requests', 'submitted_by_shift')) {
                $table->dropColumn('submitted_by_shift');
            }
            if (Schema::connection($this->connection)->hasColumn('approval_requests', 'submitted_by_designation')) {
                $table->dropColumn('submitted_by_designation');
            }
        });
    }
};
