<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MigrateDualDatabasesCommand extends Command
{
    protected $signature = 'pos:migrate {--seed : Seed demo data into MySQL client and push initial sync to PostgreSQL central}';

    protected $description = 'Run client migrations on MySQL (mysql_client) and central migrations on PostgreSQL (pgsql_central)';

    public function handle(): int
    {
        $this->info('Running Client POS migrations on MySQL (mysql_client)...');
        $this->call('migrate', [
            '--database' => 'mysql_client',
            '--path' => 'database/migrations/client',
            '--force' => true,
        ]);

        $this->info('Running Central Consolidated migrations on PostgreSQL (pgsql_central)...');
        $this->call('migrate', [
            '--database' => 'pgsql_central',
            '--path' => 'database/migrations/central',
            '--force' => true,
        ]);

        if ($this->option('seed')) {
            $this->info('Seeding Zyra POS demo workspace into MySQL client...');
            $this->call('db:seed', ['--force' => true]);

            $this->info('Running initial MySQL -> PostgreSQL sync...');
            $this->call('pos:sync', ['--direction' => 'push']);
        }

        $this->info('Dual-database setup complete!');
        return self::SUCCESS;
    }
}
