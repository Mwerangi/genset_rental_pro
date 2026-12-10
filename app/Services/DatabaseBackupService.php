<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    public function directory(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /** Creates a backup file and returns its absolute path. Throws on failure. */
    public function backup(string $label = 'manual'): string
    {
        $config = config('database.connections.' . config('database.default'));
        $driver = $config['driver'];
        $stamp  = date('Ymd_His');
        $label  = preg_replace('/[^A-Za-z0-9_-]/', '', $label) ?: 'manual';

        if ($driver === 'sqlite') {
            $source = $config['database'];
            if ($source === ':memory:' || ! is_file($source)) {
                throw new RuntimeException('SQLite database file not found; nothing to back up.');
            }
            $target = $this->directory() . "/{$label}_{$stamp}.sqlite";
            if (! copy($source, $target)) {
                throw new RuntimeException('Could not copy the SQLite database.');
            }

            return $target;
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Backups are not supported for the [{$driver}] driver.");
        }

        $target  = $this->directory() . "/{$label}_{$stamp}.sql";
        $process = new Process([
            $this->binary('mysqldump'),
            '-h' . $config['host'],
            '-P' . $config['port'],
            '-u' . $config['username'],
            '--single-transaction',
            '--skip-triggers',
            '--result-file=' . $target,
            $config['database'],
        ], null, ['MYSQL_PWD' => (string) $config['password']]);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);
            throw new RuntimeException('mysqldump failed: ' . trim($process->getErrorOutput()));
        }

        return $target;
    }

    /** Restores a backup file into the current database. */
    public function restore(string $file): void
    {
        $config = config('database.connections.' . config('database.default'));
        $driver = $config['driver'];

        if ($driver === 'sqlite') {
            if (! copy($file, $config['database'])) {
                throw new RuntimeException('Could not restore the SQLite database.');
            }

            return;
        }

        $process = new Process([
            $this->binary('mysql'),
            '-h' . $config['host'],
            '-P' . $config['port'],
            '-u' . $config['username'],
            $config['database'],
        ], null, ['MYSQL_PWD' => (string) $config['password']]);
        $process->setInput(fopen($file, 'r'));
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Restore failed: ' . trim($process->getErrorOutput()));
        }
    }

    public function list(): array
    {
        $files = glob($this->directory() . '/*.{sql,sqlite}', GLOB_BRACE) ?: [];
        rsort($files);

        return $files;
    }

    /** Keeps only the newest $keep backups. */
    public function prune(int $keep = 20): void
    {
        foreach (array_slice($this->list(), $keep) as $old) {
            @unlink($old);
        }
    }

    private function binary(string $name): string
    {
        $env = env(strtoupper($name) . '_PATH');
        if ($env && is_executable($env)) {
            return $env;
        }

        $found = (new ExecutableFinder())->find($name, null, [
            '/Applications/XAMPP/bin', '/opt/homebrew/bin', '/usr/local/bin', '/usr/local/mysql/bin', '/usr/bin',
        ]);
        if (! $found) {
            throw new RuntimeException("Could not find {$name}. Set " . strtoupper($name) . '_PATH in .env.');
        }

        return $found;
    }
}
