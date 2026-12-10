<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class DatabaseRestore extends Command
{
    protected $signature = 'db:restore {file? : Backup file name or path (omit to choose from the list)}';
    protected $description = 'Restore the database from a backup file (takes a safety backup first)';

    public function handle(DatabaseBackupService $service): int
    {
        $file = $this->argument('file');

        if (! $file) {
            $list = $service->list();
            if (! $list) {
                $this->error('No backups found.');

                return self::FAILURE;
            }
            $file = $this->choice('Which backup?', array_map('basename', $list), 0);
        }

        if (! is_file($file)) {
            $file = $service->directory() . '/' . basename($file);
        }
        if (! is_file($file)) {
            $this->error('Backup file not found.');

            return self::FAILURE;
        }

        if (! $this->confirm('This overwrites the current database with ' . basename($file) . '. Continue?')) {
            return self::SUCCESS;
        }

        try {
            $safety = $service->backup('before-restore');
            $this->line('Safety backup of current state: ' . basename($safety));
            $service->restore($file);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Database restored from ' . basename($file));

        return self::SUCCESS;
    }
}
