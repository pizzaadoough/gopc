<?php
declare(strict_types=1);

const ITERATIONS = 200;
const WARMUP = 10;
const FIXTURE = __DIR__ . '/info.php';
const LOCAL_ONLY = true;

// CLI is also accepted for a local smoke check of this same script.
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    if (PHP_SAPI !== 'fpm-fcgi' ||
        (LOCAL_ONLY && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true))) {
        http_response_code(403);
        exit("Private FPM benchmark.\n");
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit("GET only.\n");
    }
}

ini_set('display_errors', '0');
error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity);
});

function bench_summary(array $samples): array
{
    sort($samples, SORT_NUMERIC);
    $n = count($samples);
    $mid = intdiv($n, 2);
    return [
        'Mean'   => array_sum($samples) / $n / 1e6,
        'Median' => ($n % 2 ? $samples[$mid] : ($samples[$mid - 1] + $samples[$mid]) / 2) / 1e6,
        'P95'    => $samples[(int) ceil($n * 0.95) - 1] / 1e6,
        'Min'    => $samples[0] / 1e6,
        'Max'    => $samples[$n - 1] / 1e6,
    ];
}

try {
    if (!function_exists('gc_load') || !function_exists('gc_stats')) {
        throw new RuntimeException('Matching loader required');
    }
    if (!is_readable(FIXTURE)) throw new RuntimeException('Missing encoded fixture');
    $before = gc_stats();
    if (empty($before['enabled'])) throw new RuntimeException('Loader disabled');
    $opcache = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
    $samples = [];
    $firstBytes = 0;
    ob_start();
    try {
        for ($i = 0; $i < ITERATIONS; ++$i) {
            $start = hrtime(true);
            include FIXTURE;
            $elapsed = hrtime(true) - $start;
            if ($i === 0) {
                $output = ob_get_contents();
                if (!is_string($output) || !str_contains($output, 'PHP Version') || !str_contains($output, 'phpinfo()')) {
                    throw new RuntimeException('Fixture did not produce phpinfo output');
                }
                $firstBytes = strlen($output);
                unset($output);
            } elseif (!ob_get_length()) {
                throw new RuntimeException('Empty fixture output');
            }
            ob_clean();
            $samples[] = $elapsed;
        }
    } finally {
        ob_end_clean();
    }
    $after = gc_stats();
    $events = ['hits', 'misses', 'stores', 'rejects', 'evictions', 'flushes', 'recoveries', 'verifies', 'digests', 'memos'];
    $delta = [];
    foreach ($events as $key) $delta[$key] = $after[$key] - $before[$key];
    $warm = array_slice($samples, WARMUP);
    printf("Give Our PHP Coffee | PHP %s | %s | %s\n", PHP_VERSION, PHP_ZTS ? 'ZTS' : 'NTS', PHP_SAPI);
    printf("OPcache: %s | Worker PID: %d\n", !empty($opcache['opcache_enabled']) ? 'ON' : 'OFF', getmypid());
    printf("Executions: %d | Warmup: %d | Warm samples: %d\n", ITERATIONS, WARMUP, count($warm));
    printf("First execution: %.6f ms (not necessarily cold)\n", $samples[0] / 1e6);
    foreach (bench_summary($warm) as $label => $ms) printf("Warm %-6s : %.6f ms\n", $label, $ms);
    printf("Total timed executions: %.6f ms\n", array_sum($samples) / 1e6);
    printf("First buffered output: %d bytes (discarded)\n", $firstBytes);
    echo "\nStatistics before:\n"; print_r($before);
    echo "\nStatistics after:\n"; print_r($after);
    echo "\nEvent counter deltas:\n"; print_r($delta);
    $lookups = $delta['hits'] + $delta['misses'];
    if ($delta['hits'] >= 0 && $delta['misses'] >= 0 && $lookups > 0) {
        printf("Observed cache hit rate: %.2f%%\n", 100 * $delta['hits'] / $lookups);
    }
    echo "\nShared-cache deltas can include other FPM workers. Authentication\n";
    echo "counters are worker/thread-local; images and bytes are request-local.\n";
    echo "No statistics reset or cache flush was performed.\n";
    if ($lookups !== ITERATIONS || min($delta) < 0) {
        echo "NOTE: Cache lookups differ from the isolated request expectation, or counters were reset; do not treat shared deltas as per-request results.\n";
    }
} catch (Throwable $e) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Benchmark failed: ' . $e->getMessage() . "\n");
    } else {
        error_log('GOPC benchmark failed: ' . $e->getMessage());
        http_response_code(500);
        echo "Benchmark failed; check the PHP error log.\n";
    }
    exit(1);
}
