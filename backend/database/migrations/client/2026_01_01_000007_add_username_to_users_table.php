<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql_client';

    public function up(): void
    {
        if (! Schema::connection($this->connection)->hasColumn('users', 'username')) {
            Schema::connection($this->connection)->table('users', function (Blueprint $table) {
                $table->string('username', 80)->nullable()->unique()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection($this->connection)->hasColumn('users', 'username')) {
            Schema::connection($this->connection)->table('users', function (Blueprint $table) {
                $table->dropColumn('username');
            });
        }
    }
};
