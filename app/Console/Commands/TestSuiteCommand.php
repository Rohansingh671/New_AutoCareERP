<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

/**
 * ═══════════════════════════════════════════════════════════════
 * Autocare Master Test Runner
 * Full automated testing suite: setup → seed → test → report
 * ═══════════════════════════════════════════════════════════════
 *
 * Usage:
 *   php artisan test:suite                  — Full run (setup + seed + test + report)
 *   php artisan test:suite --skip-setup     — Skip DB setup, run tests only
 *   php artisan test:suite --skip-seed      — Skip seeding
 *   php artisan test:suite --suite=Feature  — Run only Feature tests
 *   php artisan test:suite --fresh          — Drop all tables and re-migrate
 *   php artisan test:suite --report-only    — Generate report from last JUnit XML
 */
class TestSuiteCommand extends Command
{
    protected $signature = 'test:suite
        {--skip-setup : Skip database creation and migration}
        {--skip-seed : Skip seeding test data}
        {--fresh : Drop all tables and re-migrate}
        {--suite= : Run specific test suite (Unit, Feature)}
        {--filter= : Filter tests by name}
        {--report-only : Only generate report from last XML}
        {--format=all : Report format (html, json, all)}
        {--keep-data : Do not wipe data after tests (default behavior)}';

    protected $description = 'Run the complete Autocare automated testing suite with setup, seeding, testing, and reporting';

    public function handle(): int
    {
        $this->printBanner();

        if ($this->option('report-only')) {
            return $this->generateReport();
        }

        $steps = [
            'Database Setup' => !$this->option('skip-setup'),
            'Data Seeding' => !$this->option('skip-seed'),
            'Running Tests' => true,
            'Report Generation' => true,
        ];

        $activeSteps = array_filter($steps);
        $this->info("Steps to execute: " . implode(' → ', array_keys($activeSteps)));
        $this->info('');

        // ── Step 1: Database Setup ──────────────────────
        if ($steps['Database Setup']) {
            $this->step('1', 'Database Setup');

            if (!$this->setupDatabase()) {
                $this->error('Database setup failed. Aborting.');
                return 1;
            }
        }

        // ── Step 2: Seed Data ──────────────────────────
        if ($steps['Data Seeding']) {
            $this->step('2', 'Seeding Test Data');

            if (!$this->seedData()) {
                $this->error('Data seeding failed. Aborting.');
                return 1;
            }
        }

        // ── Step 3: Run Tests ──────────────────────────
        $this->step('3', 'Running Tests');
        $exitCode = $this->runTests();

        // ── Step 4: Generate Reports ───────────────────
        $this->step('4', 'Generating Reports');
        $this->generateReport();

        // ── Summary ────────────────────────────────────
        $this->info('');
        if ($exitCode === 0) {
            $this->info('╔══════════════════════════════════════════════════════╗');
            $this->info('║       ✅  ALL TESTS PASSED SUCCESSFULLY              ║');
            $this->info('╚══════════════════════════════════════════════════════╝');
        } else {
            $this->error('╔══════════════════════════════════════════════════════╗');
            $this->error('║       ❌  SOME TESTS FAILED — CHECK REPORT          ║');
            $this->error('╚══════════════════════════════════════════════════════╝');
        }

        $this->info('');
        $this->info('Test data has been left intact in the database.');
        $reportDir = storage_path('app' . DIRECTORY_SEPARATOR . 'test-reports');
        $this->info("Reports saved to: {$reportDir}");
        $this->info('');

        return $exitCode;
    }

    private function setupDatabase(): bool
    {
        // Use the actual configured database (no separate test database)
        $db = config('database.connections.mysql.database');
        $this->info("  Using database '{$db}'...");

        // Run migrations on the test database
        $this->info("  Running migrations...");
        try {
            if ($this->option('fresh')) {
                Artisan::call('migrate:fresh', ['--database' => 'mysql', '--force' => true]);
                $this->info("  ✓ Fresh migration completed");
            } else {
                Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
                $this->info("  ✓ Migration completed");
            }
        } catch (\Exception $e) {
            $this->error("  Migration failed: " . $e->getMessage());
            return false;
        }

        return true;
    }

    private function seedData(): bool
    {
        $this->info("  Running TestDataSeeder...");

        try {
            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\TestDataSeeder',
                '--force' => true,
            ]);
            $this->info("  ✓ Test data seeded successfully");
        } catch (\Exception $e) {
            $this->error("  Seeding failed: " . $e->getMessage());
            $this->info("  Trying individual seeders...");

            // Try built-in seeders
            $seeders = [
                'Database\\Seeders\\RolesAndPermissionsSeeder',
                'Database\\Seeders\\ChartOfAccountsSeeder',
                'Database\\Seeders\\LeaveTypesSeeder',
            ];

            foreach ($seeders as $seeder) {
                try {
                    Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
                    $this->info("  ✓ {$seeder}");
                } catch (\Exception $e2) {
                    $this->warn("  ⚠ {$seeder}: " . $e2->getMessage());
                }
            }

            return false;
        }

        return true;
    }

    private function runTests(): int
    {
        $junitPath = storage_path('app' . DIRECTORY_SEPARATOR . 'test-results.xml');

        $phpunit = base_path('vendor' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit');
        $cmd = "php \"{$phpunit}\" --log-junit \"{$junitPath}\"";

        if ($suite = $this->option('suite')) {
            $cmd .= " --testsuite={$suite}";
        }

        if ($filter = $this->option('filter')) {
            $cmd .= " --filter={$filter}";
        }

        $process = Process::fromShellCommandline($cmd, base_path());
        $process->setTimeout(600);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        return $process->getExitCode();
    }

    private function generateReport(): int
    {
        $format = $this->option('format') ?? 'all';
        $junitPath = storage_path('app' . DIRECTORY_SEPARATOR . 'test-results.xml');

        if (!file_exists($junitPath)) {
            $this->warn('  No test results XML found — skipping report generation.');
            return 0;
        }

        $opts = [
            '--format' => $format,
            '--from-xml' => $junitPath,
        ];

        try {
            Artisan::call('test:report', $opts);
            $this->info(Artisan::output());
        } catch (\Exception $e) {
            $this->warn("  Report generation skipped: " . $e->getMessage());
        }

        return 0;
    }

    private function step(string $number, string $title): void
    {
        $this->info('');
        $this->info("━━━ Step {$number}: {$title} ━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    }

    private function printBanner(): void
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════╗');
        $this->info('║                                                          ║');
        $this->info('║    █████╗ ██████╗ ████████╗██╗  ██╗ █████╗              ║');
        $this->info('║   ██╔══██╗██╔══██╗╚══██╔══╝██║  ██║██╔══██╗             ║');
        $this->info('║   ███████║██████╔╝   ██║   ███████║███████║             ║');
        $this->info('║   ██╔══██║██╔══██╗   ██║   ██╔══██║██╔══██║             ║');
        $this->info('║   ██║  ██║██║  ██║   ██║   ██║  ██║██║  ██║             ║');
        $this->info('║   ╚═╝  ╚═╝╚═╝  ╚═╝   ╚═╝   ╚═╝  ╚═╝╚═╝  ╚═╝             ║');
        $this->info('║                                                          ║');
        $this->info('║         Automated Testing Suite v1.0                     ║');
        $this->info('║         Autocare Accounting Platform                   ║');
        $this->info('║                                                          ║');
        $this->info('╚══════════════════════════════════════════════════════════╝');
        $this->info('');
    }
}
