<?php

namespace App\Console\Commands;

use App\Services\CacheMonitor;
use Illuminate\Console\Command;

/** The file and database cache stores never delete expired entries on their own. */
class CachePruneExpired extends Command
{
    protected $signature = 'cache:prune-expired';
    protected $description = 'Delete expired entries from the file or database cache store';

    public function handle(CacheMonitor $cache): int
    {
        $this->info($cache->clear('expired'));

        return self::SUCCESS;
    }
}
