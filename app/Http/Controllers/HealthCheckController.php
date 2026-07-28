<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * HealthCheckController
 *
 * Provides system health diagnostics for:
 * - PHP version verification
 * - MySQL database connectivity
 * - Redis connectivity and read/write integrity
 * - Queue system responsiveness
 * - File storage write permissions
 *
 * This controller is used by:
 * 1. The /health UI page for visual diagnostics
 * 2. The /health/json endpoint for automated monitoring
 * 3. Supervisor health scripts
 * 4. Load balancer health probes
 */
class HealthCheckController extends Controller
{
    /**
     * Minimum required PHP version for this platform.
     */
    private const REQUIRED_PHP_VERSION = '8.3.0';

    /**
     * Display the visual health check dashboard.
     */
    public function index(Request $request): \Illuminate\View\View
    {
        $checks = $this->runAllChecks();

        return view('health', [
            'checks'     => $checks,
            'allHealthy' => $this->allPassing($checks),
            'checkedAt'  => now()->toDateTimeString(),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
        ]);
    }

    /**
     * Return a machine-readable JSON health status.
     * Used by monitoring tools, load balancers, and Supervisor scripts.
     */
    public function json(Request $request): JsonResponse
    {
        $checks = $this->runAllChecks();

        $statusCode = $this->allPassing($checks) ? 200 : 503;

        return response()->json([
            'status'     => $this->allPassing($checks) ? 'healthy' : 'degraded',
            'timestamp'  => now()->toIso8601String(),
            'version'    => config('app.version', '1.0.0'),
            'environment' => config('app.env'),
            'checks'     => [
                'php'      => $checks['php']['passing'],
                'database' => $checks['database']['passing'],
                'redis'    => $checks['redis']['passing'],
                'queue'    => $checks['queue']['passing'],
                'storage'  => $checks['storage']['passing'],
            ],
            'details' => array_map(fn($check) => [
                'passing' => $check['passing'],
                'message' => $check['message'],
            ], $checks),
        ], $statusCode);
    }

    /**
     * Execute all health checks and return results.
     *
     * @return array<string, array{passing: bool, message: string, detail: string|null}>
     */
    private function runAllChecks(): array
    {
        return [
            'php'      => $this->checkPhp(),
            'database' => $this->checkDatabase(),
            'redis'    => $this->checkRedis(),
            'queue'    => $this->checkQueue(),
            'storage'  => $this->checkStorage(),
        ];
    }

    /**
     * Verify PHP version meets minimum platform requirement.
     *
     * @return array{passing: bool, message: string, detail: string|null}
     */
    private function checkPhp(): array
    {
        $currentVersion  = PHP_VERSION;
        $passing         = version_compare($currentVersion, self::REQUIRED_PHP_VERSION, '>=');

        return [
            'passing' => $passing,
            'message' => $passing
                ? "PHP {$currentVersion} — meets minimum requirement"
                : "PHP {$currentVersion} — minimum required is " . self::REQUIRED_PHP_VERSION,
            'detail' => $passing ? null : 'Please upgrade PHP to 8.3.0 or higher.',
        ];
    }

    /**
     * Verify MySQL connectivity by executing a lightweight query.
     *
     * @return array{passing: bool, message: string, detail: string|null}
     */
    private function checkDatabase(): array
    {
        try {
            // Execute a lightweight query that tests connection without touching user data
            DB::select('SELECT 1 AS result');

            $dbVersion = DB::selectOne('SELECT VERSION() AS version');

            return [
                'passing' => true,
                'message' => 'MySQL connected — version ' . ($dbVersion->version ?? 'unknown'),
                'detail'  => null,
            ];
        } catch (Throwable $e) {
            return [
                'passing' => false,
                'message' => 'MySQL connection failed',
                // Never expose connection credentials or hostnames in output
                'detail'  => 'Check DB_HOST, DB_DATABASE, DB_USERNAME, and DB_PASSWORD in your .env file.',
            ];
        }
    }

    /**
     * Verify Redis connectivity by performing a ping, write, and read cycle.
     *
     * @return array{passing: bool, message: string, detail: string|null}
     */
    private function checkRedis(): array
    {
        try {
            // Test 1: Ping
            $ping = Redis::ping();

            // Test 2: Write a value with expiry
            $testKey   = 'health_check_' . uniqid('', true);
            $testValue = 'ok_' . time();

            Redis::setex($testKey, 10, $testValue);

            // Test 3: Read the value back
            $retrieved = Redis::get($testKey);

            // Test 4: Clean up
            Redis::del($testKey);

            $writeReadPassing = ($retrieved === $testValue);

            if (!$writeReadPassing) {
                return [
                    'passing' => false,
                    'message' => 'Redis write/read integrity check failed',
                    'detail'  => 'Redis connected but data integrity could not be verified.',
                ];
            }

            return [
                'passing' => true,
                'message' => 'Redis connected — ping/write/read all passing',
                'detail'  => null,
            ];
        } catch (Throwable $e) {
            return [
                'passing' => false,
                'message' => 'Redis connection failed',
                'detail'  => 'Check REDIS_HOST, REDIS_PORT, and REDIS_PASSWORD in your .env file.',
            ];
        }
    }

    /**
     * Verify the queue system is configured and reachable.
     *
     * @return array{passing: bool, message: string, detail: string|null}
     */
    private function checkQueue(): array
    {
        try {
            $connection = config('queue.default');
            $driver     = config("queue.connections.{$connection}.driver", 'unknown');

            // For Redis-backed queues, verify the Redis connection is reachable
            if ($driver === 'redis') {
                $redisConnection = config("queue.connections.{$connection}.connection", 'default');
                Redis::connection($redisConnection)->ping();
            }

            return [
                'passing' => true,
                'message' => "Queue driver '{$driver}' is reachable",
                'detail'  => null,
            ];
        } catch (Throwable $e) {
            return [
                'passing' => false,
                'message' => 'Queue system is not reachable',
                'detail'  => 'Check QUEUE_CONNECTION and Redis configuration in your .env file.',
            ];
        }
    }

    /**
     * Verify the local storage disk has write permissions.
     *
     * @return array{passing: bool, message: string, detail: string|null}
     */
    private function checkStorage(): array
    {
        try {
            $testFile    = 'health_check_' . uniqid('', true) . '.tmp';
            $testContent = 'health_check_' . time();

            // Write test file
            Storage::disk('local')->put($testFile, $testContent);

            // Read test file
            $retrieved = Storage::disk('local')->get($testFile);

            // Delete test file
            Storage::disk('local')->delete($testFile);

            $passing = ($retrieved === $testContent);

            return [
                'passing' => $passing,
                'message' => $passing
                    ? 'Storage is writable — read/write verified'
                    : 'Storage write/read integrity failed',
                'detail' => $passing ? null : 'Check file permissions on the storage/ directory.',
            ];
        } catch (Throwable $e) {
            return [
                'passing' => false,
                'message' => 'Storage is not writable',
                'detail'  => 'Run: chmod -R 775 storage bootstrap/cache',
            ];
        }
    }

    /**
     * Determine if all checks are passing.
     *
     * @param array<string, array{passing: bool, message: string, detail: string|null}> $checks
     */
    private function allPassing(array $checks): bool
    {
        foreach ($checks as $check) {
            if (!$check['passing']) {
                return false;
            }
        }
        return true;
    }
}