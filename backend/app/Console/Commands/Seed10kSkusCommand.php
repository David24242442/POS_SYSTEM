<?php

namespace App\Console\Commands;

use App\Services\BulkSkuGeneratorService;
use Illuminate\Console\Command;

class Seed10kSkusCommand extends Command
{
    protected $signature = 'pos:seed-10k {--count=10000 : Total target SKU count in inventory}';

    protected $description = 'Populate inventory with 10,000 realistic SKUs using fast chunked inserts';

    public function handle(BulkSkuGeneratorService $generator): int
    {
        $target = max(1, (int) $this->option('count'));
        $this->info("Ensuring {$target} SKUs exist in ADOM inventory...");

        $result = $generator->ensureSkuCount($target);

        $this->info("Done! Created {$result['created']} SKUs (Total: {$result['total']}) in {$result['duration_ms']} ms.");

        return self::SUCCESS;
    }
}
