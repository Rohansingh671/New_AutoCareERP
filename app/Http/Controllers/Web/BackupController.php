<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function index()
    {
        $company = auth()->user()->company;
        $backupDir = storage_path('app/backups');
        $backups = [];

        if (is_dir($backupDir)) {
            $files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                if (pathinfo($file, PATHINFO_EXTENSION) !== 'sql') continue;

                $filePath = $backupDir . DIRECTORY_SEPARATOR . $file;
                $backups[] = (object)[
                    'filename' => $file,
                    'size' => filesize($filePath),
                    'date' => filemtime($filePath),
                ];
            }
        }

        return view('settings.backups', compact('backups', 'company'));
    }

    public function create()
    {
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
            // Fallback: PHP-based export using PDO
            try {
                $this->phpDatabaseExport($path);
            } catch (\Exception $e) {
                return back()->with('error', 'Backup failed: ' . $e->getMessage());
            }
        }

        // Verify file was created and has content
        if (!file_exists($path) || filesize($path) === 0) {
            if (file_exists($path)) {
                unlink($path);
            }
            return back()->with('error', 'Backup failed: empty backup file generated.');
        }

        return back()->with('success', 'Backup created successfully: ' . $filename);
    }

    public function download($filename)
    {
        // Validate filename to prevent path traversal
        if (!$this->isValidFilename($filename)) {
            abort(403, 'Invalid filename.');
        }

        $path = storage_path('app/backups/' . $filename);

        if (!file_exists($path)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($path);
    }

    public function destroy($filename)
    {
        // Validate filename to prevent path traversal
        if (!$this->isValidFilename($filename)) {
            abort(403, 'Invalid filename.');
        }

        $path = storage_path('app/backups/' . $filename);

        if (file_exists($path)) {
            unlink($path);
            return back()->with('success', 'Backup deleted successfully.');
        }

        return back()->with('error', 'Backup file not found.');
    }

    /**
     * Validate that a filename does not contain path traversal characters.
     */
    private function isValidFilename(string $filename): bool
    {
        // Must be a .sql file, no directory separators or traversals
        if (preg_match('/[\/\\\\]/', $filename)) return false;
        if (str_contains($filename, '..')) return false;
        if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') return false;
        return true;
    }

    /**
     * PHP-based database export fallback when mysqldump is not available.
     */
    private function phpDatabaseExport(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $sql = "-- Autocare Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Database: " . config('database.connections.mysql.database') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            // Get CREATE TABLE statement
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= $createStmt['Create Table'] . ";\n\n";

            // Get table data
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
}
