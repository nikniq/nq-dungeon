<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** A dated db:dump into storage/app/private/backups, keeping the newest few. Scheduled daily. */
class DbBackup extends Command
{
    protected $signature = 'db:backup {--keep=14 : how many daily dumps to keep}';
    protected $description = 'Write a dated database dump and remove the oldest beyond --keep';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $path = $dir.'/db-'.now()->format('Y-m-d').'.json.gz';
        if ($this->call('db:dump', ['path' => str_replace(base_path().'/', '', $path)]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        $files = glob($dir.'/db-*.json.gz') ?: [];
        rsort($files);
        foreach (array_slice($files, max(1, (int) $this->option('keep'))) as $old) {
            @unlink($old);
        }
        $this->info('Backup written to '.str_replace(base_path().'/', '', $path).'; '.min(count($files), max(1, (int) $this->option('keep'))).' kept.');

        return self::SUCCESS;
    }
}
