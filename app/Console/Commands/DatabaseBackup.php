<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup {--label=manual : Prefix for the backup file name}';
    protected $description = 'Create a backup (restore point) of the current database';

    public function handle(DatabaseBackupService $service): int
    {
        try {
            $path = $service->backup($this->option('label'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup created: ' . $path . ' (' . round(filesize($path) / 1024) . ' KB)');

        return self::SUCCESS;
    }
}
