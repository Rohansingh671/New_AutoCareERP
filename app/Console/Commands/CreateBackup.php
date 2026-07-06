<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateBackup extends Command
{
    protected $signature = 'backup:create';
    protected $description = 'Create a database backup and clean up old backups based on retention settings';

    public function handle()
    {
        $this->info('Starting database backup...');

        $dbHost = config('database.connections.mysql.host');
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbPort = config('database.connections.mysql.port', 3306);
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $path = storage_path('app/backups/' . $filename);

        // Ensure directory exists
        Storage::makeDirectory('backups');

        // Try mysqldump first
        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s 2>&1',
            escapeshellarg($dbHost),
            escapeshellarg($dbPort),
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName),
            escapeshellarg($path)
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            $this->warn('mysqldump failed, falling back to PHP-based export...');
            try {
                $this->phpDatabaseExport($path);
            } catch (\Exception $e) {
                $this->error('Backup failed: ' . $e->getMessage());
                return Command::FAILURE;
            }
        }

        if (!file_exists($path) || filesize($path) === 0) {
            if (file_exists($path)) {
                unlink($path);
            }
            $this->error('Backup failed: empty backup file generated.');
            return Command::FAILURE;
        }

        $size = $this->formatBytes(filesize($path));
        $this->info("Backup created: {$filename} ({$size})");

        // Clean up old backups based on retention settings
        $this->cleanupOldBackups();

        $this->info('Backup process completed successfully.');
        return Command::SUCCESS;
    }

    private function cleanupOldBackups(): void
    {
        // Get the minimum retention days across all companies (use the most conservative)
        $retentionDays = Company::whereNotNull('settings')
            ->get()
            ->map(function ($company) {
                $settings = $company->settings ?? [];
                return $settings['backup_retention_days'] ?? 30;
            })
            ->min() ?? 30;

        $this->info("Cleaning up backups older than {$retentionDays} days...");

        $backupDir = storage_path('app/backups');
        if (!is_dir($backupDir)) return;

        $cutoffTime = time() - ($retentionDays * 86400);
        $deleted = 0;

        foreach (scandir($backupDir) as $file) {
            if ($file === '.' || $file === '..') continue;
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'sql') continue;

            $filePath = $backupDir . DIRECTORY_SEPARATOR . $file;
            if (filemtime($filePath) < $cutoffTime) {
                unlink($filePath);
                $deleted++;
                $this->line("  Deleted: {$file}");
            }
        }

        $this->info("Cleaned up {$deleted} old backup(s).");
    }

    private function phpDatabaseExport(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $sql = "-- Autocare Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Database: " . config('database.connections.mysql.database') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= $createStmt['Create Table'] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows) > 0) {
                foreach ($rows as $row) {
                    $values = array_map(function ($value) use ($pdo) {
                        if ($value === null) return 'NULL';
                        return $pdo->quote($value);
                    }, $row);
                    $sql .= "INSERT INTO `{$table}` VALUES(" . implode(', ', $values) . ");\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        file_put_contents($path, $sql);
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $factor = floor((strlen($bytes) - 1) / 3);
        return sprintf("%.2f %s", $bytes / pow(1024, $factor), $units[$factor] ?? 'TB');
    }
}
