**GOPC - Test Environment**

**1. Environment**

- Operating system: Ubuntu 24.04 LTS
- Host processor: Intel Xeon E5530
- Virtual CPUs: 4 vCPUs
- Memory: 8 GB RAM
- PHP runtime: PHP 8.3.6
- Web server: Nginx
- PHP interfaces: CLI and FPM

Install the following packages from the Ubuntu repositories:

```bash
sudo apt update
sudo apt install nginx php8.3-cli php8.3-fpm php8.3-opcache php8.3-common
```

Verify that the installed PHP runtime and loader have compatible versions, ABIs, architectures, and thread-safety configurations. The standard Ubuntu PHP packages use NTS builds. The installed PHP patch version may differ from the tested version due to package updates.

**2. CLI Test**

From the directory containing `test-exec.php`, run:

```bash
php -n -d "extension=/absolute/path/to/gc_loader.so" test-exec.php
```

Replace `/absolute/path/to/` with the actual loader directory. The `-n` option runs PHP without loading its default configuration files.

**3. PHP-FPM Test**

Place `gc_loader.so` in the PHP extension directory, or specify its absolute path in the configuration below.

Create `/etc/php/8.3/mods-available/gopc.ini` with the following content:

```ini
extension=gc_loader.so
```

If the loader is outside the PHP extension directory, specify its absolute path:

```ini
extension=/absolute/path/to/gc_loader.so
```

Enable the loader for PHP-FPM only and restart the service:

```bash
sudo phpenmod -v 8.3 -s fpm gopc
sudo systemctl restart php8.3-fpm
```

The `phpenmod` command creates the required symbolic link in `/etc/php/8.3/fpm/conf.d/`.

Configure Nginx to serve PHP requests through PHP-FPM. Place `test-exec.php` in the configured document root and access it through the web server in a controlled test environment.

**4. Benchmark Results (PHP-FPM)**

```text
Give Our PHP Coffee | PHP 8.3.6 | NTS | fpm-fcgi
OPcache: ON | Worker PID: 15387
Executions: 200 | Warmup: 10 | Warm samples: 190
First execution: 5.594792 ms (not necessarily cold)
Warm Mean   : 0.658410 ms
Warm Median : 0.662110 ms
Warm P95    : 0.675613 ms
Warm Min    : 0.637964 ms
Warm Max    : 0.702964 ms
Total timed executions: 136.632165 ms
First buffered output: 72455 bytes (discarded)
```

**Cache statistics before execution:**

```text
Array
(
    [enabled] => 1
    [hits] => 0
    [misses] => 0
    [stores] => 0
    [rejects] => 0
    [evictions] => 0
    [flushes] => 0
    [recoveries] => 0
    [entries] => 0
    [slots] => 4096
    [used] => 0
    [capacity] => 134217728
    [verifies] => 0
    [digests] => 0
    [memos] => 0
    [images] => 0
    [bytes] => 0
)
```

**Cache statistics after execution:**

```text
Array
(
    [enabled] => 1
    [hits] => 199
    [misses] => 1
    [stores] => 1
    [rejects] => 0
    [evictions] => 0
    [flushes] => 0
    [recoveries] => 0
    [entries] => 1
    [slots] => 4096
    [used] => 1464
    [capacity] => 134217728
    [verifies] => 1
    [digests] => 0
    [memos] => 199
    [images] => 1
    [bytes] => 1528
)
```

**Event counter deltas:**

```text
Array
(
    [hits] => 199
    [misses] => 1
    [stores] => 1
    [rejects] => 0
    [evictions] => 0
    [flushes] => 0
    [recoveries] => 0
    [verifies] => 1
    [digests] => 0
    [memos] => 199
)
Observed cache hit rate: 99.50%

Shared-cache deltas can include other FPM workers. Authentication
counters are worker/thread-local; images and bytes are request-local.
No statistics reset or cache flush was performed.
```

These results reflect the test environment and are provided for reference only. Actual performance may vary depending on hardware, PHP settings, system load, and workload.
