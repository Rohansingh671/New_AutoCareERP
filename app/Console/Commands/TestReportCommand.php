<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * ═══════════════════════════════════════════════════════════════
 * Autocare Test Report Generator
 * Generates HTML + JSON test reports with detailed results
 * ═══════════════════════════════════════════════════════════════
 *
 * Usage: php artisan test:report [--suite=Unit|Feature] [--filter=TestName]
 */
class TestReportCommand extends Command
{
    protected $signature = 'test:report
        {--suite= : Run specific test suite (Unit, Feature)}
        {--filter= : Filter tests by name}
        {--format=all : Output format (html, json, all)}
        {--from-xml= : Parse existing JUnit XML file instead of running tests}';

    protected $description = 'Run tests and generate a detailed HTML/JSON report';

    private array $results = [];
    private float $startTime;
    private int $totalTests = 0;
    private int $passed = 0;
    private int $failed = 0;
    private int $skipped = 0;
    private int $errors = 0;

    public function handle(): int
    {
        $this->startTime = microtime(true);
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════╗');
        $this->info('║     Autocare Automated Testing Suite Report        ║');
        $this->info('╚══════════════════════════════════════════════════════╝');
        $this->info('');

        $junitPath = $this->option('from-xml');

        if ($junitPath && file_exists($junitPath)) {
            // Parse existing XML — no need to run tests again
            $this->info('Generating report from existing test results...');
            $this->parseJunitXml($junitPath);
        } else {
            // Run tests and generate XML
            $junitPath = storage_path('app' . DIRECTORY_SEPARATOR . 'test-results.xml');
            $phpunit = base_path('vendor' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit');
            $fullCommand = "php \"{$phpunit}\" --log-junit \"{$junitPath}\"";

            if ($suite = $this->option('suite')) {
                $fullCommand .= " --testsuite={$suite}";
            }
            if ($filter = $this->option('filter')) {
                $fullCommand .= " --filter={$filter}";
            }

            $this->info("Running: {$fullCommand}");
            $this->info('');

            $process = Process::fromShellCommandline($fullCommand, base_path());
            $process->setTimeout(600);
            $process->run(function ($type, $buffer) {
                $this->output->write($buffer);
            });

            if (file_exists($junitPath)) {
                $this->parseJunitXml($junitPath);
            } else {
                $this->error('Test execution produced no JUnit XML output.');
                return 1;
            }
        }

        $duration = round(microtime(true) - $this->startTime, 2);

        // Generate reports
        $format = $this->option('format');
        $reportDir = storage_path('app' . DIRECTORY_SEPARATOR . 'test-reports');

        if (!is_dir($reportDir)) {
            mkdir($reportDir, 0755, true);
        }

        $timestamp = date('Y-m-d_H-i-s');

        if (in_array($format, ['json', 'all'])) {
            $jsonPath = "{$reportDir}/report_{$timestamp}.json";
            $this->generateJsonReport($jsonPath, $duration);
            $this->info("JSON report: {$jsonPath}");
        }

        if (in_array($format, ['html', 'all'])) {
            $htmlPath = "{$reportDir}/report_{$timestamp}.html";
            $this->generateHtmlReport($htmlPath, $duration);
            $this->info("HTML report: {$htmlPath}");
        }

        // Print summary
        $this->printSummary($duration);

        // Cleanup JUnit file
        @unlink($junitPath);

        return $this->failed > 0 || $this->errors > 0 ? 1 : 0;
    }

    private function buildCommand(): string
    {
        $cmd = 'php artisan test';

        if ($suite = $this->option('suite')) {
            $cmd .= " --testsuite={$suite}";
        }

        if ($filter = $this->option('filter')) {
            $cmd .= " --filter={$filter}";
        }

        return $cmd;
    }

    private function parseJunitXml(string $path): void
    {
        $xml = simplexml_load_file($path);
        if (!$xml) {
            return;
        }

        foreach ($xml->testsuite as $suite) {
            $this->parseSuite($suite);
        }
    }

    private function parseSuite(\SimpleXMLElement $suite): void
    {
        $suiteName = (string)$suite['name'];

        foreach ($suite->testcase as $testcase) {
            $this->totalTests++;
            $className = (string)$testcase['class'];
            $testName = (string)$testcase['name'];
            $time = (float)$testcase['time'];

            $status = 'passed';
            $message = '';

            if ($testcase->failure) {
                $status = 'failed';
                $message = (string)$testcase->failure;
                $this->failed++;
            } elseif ($testcase->error) {
                $status = 'error';
                $message = (string)$testcase->error;
                $this->errors++;
            } elseif ($testcase->skipped) {
                $status = 'skipped';
                $this->skipped++;
            } else {
                $this->passed++;
            }

            $this->results[] = [
                'suite' => $suiteName,
                'class' => $className,
                'test' => $testName,
                'status' => $status,
                'time' => round($time, 4),
                'message' => $message,
            ];
        }

        // Recursively process nested suites
        foreach ($suite->testsuite as $childSuite) {
            $this->parseSuite($childSuite);
        }
    }

    private function generateJsonReport(string $path, float $duration): void
    {
        $report = [
            'meta' => [
                'application' => 'Autocare',
                'generated_at' => now()->toIso8601String(),
                'duration_seconds' => $duration,
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'admin_credentials' => [
                'note' => 'Use these credentials to log in and verify the application after testing',
                'email' => 'admin@autocare.test',
                'password' => 'Test@12345',
                'api_login_endpoint' => '/api/login',
            ],
            'summary' => [
                'total' => $this->totalTests,
                'passed' => $this->passed,
                'failed' => $this->failed,
                'errors' => $this->errors,
                'skipped' => $this->skipped,
                'pass_rate' => $this->totalTests > 0
                    ? round(($this->passed / $this->totalTests) * 100, 1)
                    : 0,
            ],
            'suites' => $this->groupBySuite(),
            'results' => $this->results,
        ];

        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function generateHtmlReport(string $path, float $duration): void
    {
        $passRate = $this->totalTests > 0
            ? round(($this->passed / $this->totalTests) * 100, 1)
            : 0;

        $statusColor = $this->failed > 0 || $this->errors > 0 ? '#e74c3c' : '#27ae60';
        $suites = $this->groupBySuite();

        $suitesHtml = '';
        foreach ($suites as $suiteName => $tests) {
            $suitePassed = count(array_filter($tests, fn($t) => $t['status'] === 'passed'));
            $suiteTotal = count($tests);
            $suiteRate = $suiteTotal > 0 ? round(($suitePassed / $suiteTotal) * 100, 1) : 0;
            $suiteColor = $suitePassed === $suiteTotal ? '#27ae60' : '#e74c3c';

            $testsHtml = '';
            foreach ($tests as $test) {
                $icon = match ($test['status']) {
                    'passed' => '✅',
                    'failed' => '❌',
                    'error' => '💥',
                    'skipped' => '⏭️',
                    default => '❓',
                };
                $rowClass = $test['status'] === 'passed' ? '' : 'style="background:#fff5f5;"';
                $msgHtml = $test['message']
                    ? '<pre style="margin:4px 0;font-size:11px;background:#f8f8f8;padding:8px;border-radius:4px;overflow-x:auto;max-height:200px;">'
                      . htmlspecialchars(substr($test['message'], 0, 1000))
                      . '</pre>'
                    : '';

                $testsHtml .= <<<ROW
                <tr {$rowClass}>
                    <td>{$icon}</td>
                    <td><code>{$test['test']}</code>{$msgHtml}</td>
                    <td>{$test['time']}s</td>
                </tr>
ROW;
            }

            $suitesHtml .= <<<SUITE
            <div class="suite">
                <h3 style="color:{$suiteColor};">
                    {$suiteName}
                    <span style="font-size:14px;font-weight:normal;color:#666;">
                        ({$suitePassed}/{$suiteTotal} passed — {$suiteRate}%)
                    </span>
                </h3>
                <table>
                    <thead>
                        <tr><th width="40">●</th><th>Test</th><th width="80">Time</th></tr>
                    </thead>
                    <tbody>{$testsHtml}</tbody>
                </table>
            </div>
SUITE;
        }

        $timestamp = now()->format('Y-m-d H:i:s');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autocare Test Report — {$timestamp}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fa; color: #333; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #1a1a2e, #16213e); color: white; padding: 30px; border-radius: 12px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 8px; }
        .header p { opacity: 0.8; font-size: 14px; }
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .card { background: white; border-radius: 10px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .card .number { font-size: 36px; font-weight: 700; }
        .card .label { font-size: 13px; color: #666; margin-top: 4px; }
        .suite { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 8px 12px; border-bottom: 2px solid #e0e0e0; font-size: 12px; color: #666; text-transform: uppercase; }
        td { padding: 8px 12px; border-bottom: 1px solid #f0f0f0; font-size: 13px; vertical-align: top; }
        code { background: #f0f0f4; padding: 2px 6px; border-radius: 3px; font-size: 12px; }
        .progress-bar { height: 8px; background: #e0e0e0; border-radius: 4px; overflow: hidden; margin-top: 15px; }
        .progress-fill { height: 100%; border-radius: 4px; transition: width 0.5s; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧪 Autocare Test Report</h1>
            <p>Generated: {$timestamp} | Duration: {$duration}s | PHP {$this->getPhpVersion()} | Laravel {$this->getLaravelVersion()}</p>
            <div class="progress-bar" style="margin-top:15px;">
                <div class="progress-fill" style="width:{$passRate}%;background:{$statusColor};"></div>
            </div>
        </div>

        <div class="summary">
            <div class="card">
                <div class="number" style="color:#3498db;">{$this->totalTests}</div>
                <div class="label">Total Tests</div>
            </div>
            <div class="card">
                <div class="number" style="color:#27ae60;">{$this->passed}</div>
                <div class="label">Passed</div>
            </div>
            <div class="card">
                <div class="number" style="color:#e74c3c;">{$this->failed}</div>
                <div class="label">Failed</div>
            </div>
            <div class="card">
                <div class="number" style="color:#e67e22;">{$this->errors}</div>
                <div class="label">Errors</div>
            </div>
            <div class="card">
                <div class="number" style="color:#95a5a6;">{$this->skipped}</div>
                <div class="label">Skipped</div>
            </div>
            <div class="card">
                <div class="number" style="color:{$statusColor};">{$passRate}%</div>
                <div class="label">Pass Rate</div>
            </div>
        </div>

        <div class="suite" style="background:linear-gradient(135deg,#fef9e7,#fdebd0);border-left:4px solid #f39c12;">
            <h3 style="color:#e67e22;">🔑 Admin Login Credentials</h3>
            <p style="margin:8px 0;font-size:13px;color:#666;">Use these to log in and verify the application after testing:</p>
            <table>
                <tbody>
                    <tr><td style="font-weight:600;width:160px;">Email</td><td><code>admin@autocare.test</code></td></tr>
                    <tr><td style="font-weight:600;">Password</td><td><code>Test@12345</code></td></tr>
                    <tr><td style="font-weight:600;">API Login Endpoint</td><td><code>POST /api/login</code></td></tr>
                </tbody>
            </table>
        </div>

        {$suitesHtml}
    </div>
</body>
</html>
HTML;

        file_put_contents($path, $html);
    }

    private function groupBySuite(): array
    {
        $grouped = [];
        foreach ($this->results as $result) {
            $key = $result['class'] ?? $result['suite'];
            $grouped[$key][] = $result;
        }
        ksort($grouped);
        return $grouped;
    }

    private function printSummary(float $duration): void
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════╗');
        $this->info('║                   TEST SUMMARY                       ║');
        $this->info('╠══════════════════════════════════════════════════════╣');
        $this->info("║  Total:   {$this->totalTests}");
        $this->info("║  Passed:  {$this->passed}");

        if ($this->failed > 0) {
            $this->error("║  Failed:  {$this->failed}");
        } else {
            $this->info("║  Failed:  0");
        }

        if ($this->errors > 0) {
            $this->error("║  Errors:  {$this->errors}");
        } else {
            $this->info("║  Errors:  0");
        }

        $this->info("║  Skipped: {$this->skipped}");

        $passRate = $this->totalTests > 0
            ? round(($this->passed / $this->totalTests) * 100, 1)
            : 0;

        $this->info("║  Rate:    {$passRate}%");
        $this->info("║  Time:    {$duration}s");
        $this->info('╚══════════════════════════════════════════════════════╝');
        $this->info('');
    }

    private function getPhpVersion(): string
    {
        return PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    }

    private function getLaravelVersion(): string
    {
        return app()->version();
    }
}
