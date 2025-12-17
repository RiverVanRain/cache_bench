<?php

use Elgg\Cache\Config\Redis as RedisConfig;
use Elgg\Cache\Config\Files as FilesConfig;
use Elgg\Cache\QueryCache;

/** @var \Elgg\Config $config */
$config = elgg()->config;

$iterations = (int) get_input('iterations', 20000);
$disable_static = (bool) get_input('disable_static', false);
$payload_kb = (int) get_input('payload_kb', 1);

if ($iterations <= 0) {
    $iterations = 20000;
}
if ($payload_kb < 1) {
    $payload_kb = 1;
}
if ($payload_kb > 100) {
    $payload_kb = 100;
}

$payload_size = $payload_kb * 1024;

function sanitizeKey(string $key): string
{
    return str_replace(['{', '}', '(', ')', '/', '\\', '@', ':'], '_', $key);
}

function createSimplePool(string $type, string $namespace, $config): object
{
    if ($type === 'redis' && !empty($config->redis_servers)) {
        $cfg = RedisConfig::fromElggConfig($namespace, $config);
        if ($cfg) {
            return \Phpfastcache\CacheManager::getInstance('Redis', $cfg, "{$namespace}_redis");
        }
    }

    if ($type === 'files') {
        $cfg = FilesConfig::fromElggConfig($namespace, $config);
        if ($cfg) {
            return \Phpfastcache\CacheManager::getInstance('Files', $cfg, "{$namespace}_files");
        }
    }

    throw new \Exception("No {$type} driver");
}

$file_path = ($config->cacheroot ?: $config->dataroot);
$file_active = !empty($file_path) && is_writable($file_path);

$redis_enabled = (bool) $config->redis;
$redis_servers = $config->redis_servers ?: [];
$redis_active = $redis_enabled && class_exists('Redis') && !empty($redis_servers);

// QueryCache status check
$query_cache = new QueryCache($config);
$query_cache_active = $query_cache->isEnabled();

$error = '';
$results = [];

try {
    $file_pool = $file_active ? createSimplePool('files', 'bench_files', $config) : null;
    $redis_pool = $redis_active ? createSimplePool('redis', 'bench_redis', $config) : null;

    // Files: cached test (static ON)
    if ($file_pool) {
        $key_files = sanitizeKey("bench_{$payload_size}_files");
        $item = $file_pool->getItem($key_files);
        $item->set(['size' => $payload_size]);
        $item->expiresAfter(600);
        $file_pool->save($item);

        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $item = $file_pool->getItem($key_files);
            if (!$item->isHit()) {
                throw new \Exception('Files cache miss');
            }
        }
        $total_time_files = microtime(true) - $start;

        $results['Files (cached)'] = [
            'total' => $total_time_files,
            'avg_ms' => round(($total_time_files / $iterations) * 1000, 3),
            'ops_sec' => round($iterations / $total_time_files, 0),
        ];
    }

    // Redis: cached test (static ON)
    if ($redis_pool) {
        $key_redis = sanitizeKey("bench_{$payload_size}_redis");
        $item = $redis_pool->getItem($key_redis);
        $item->set(['size' => $payload_size]);
        $item->expiresAfter(600);
        $redis_pool->save($item);

        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $item = $redis_pool->getItem($key_redis);
            if (!$item->isHit()) {
                throw new \Exception('Redis cache miss');
            }
        }
        $total_time_redis = microtime(true) - $start;

        $results['Redis (cached)'] = [
            'total' => $total_time_redis,
            'avg_ms' => round(($total_time_redis / $iterations) * 1000, 3),
            'ops_sec' => round($iterations / $total_time_redis, 0),
        ];
    }

    // QueryCache: RAM-only per-request cache (LRU 50)
    if ($query_cache_active) {
        $query_key = sanitizeKey("bench_query_{$payload_size}");
        $test_data = ['size' => $payload_size, 'payload' => str_repeat('x', $payload_size)];

        // Populate cache (first call)
        $query_cache->save($query_key, $test_data);

        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $data = $query_cache->load($query_key);
            if ($data['size'] !== $payload_size) {
                throw new \Exception('QueryCache validation failed');
            }
        }
        $query_time = microtime(true) - $start;

        $results['QueryCache (RAM, LRU=50)'] = [
            'total' => $query_time,
            'avg_ms' => round(($query_time / $iterations) * 1000, 3),
            'ops_sec' => round($iterations / $query_time, 0),
        ];
    }

    // No-cache test: only if disable_static enabled
    if ($disable_static) {
        // Files no-cache (clear + write each time)
        if ($file_pool) {
            $start = microtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                $file_pool->clear();
                $item = $file_pool->getItem($key_files);
                $item->set(['size' => $payload_size]);
                $file_pool->save($item);
            }
            $clear_time_files = microtime(true) - $start;

            $results['Files (no cache)'] = [
                'total' => $clear_time_files,
                'avg_ms' => round(($clear_time_files / $iterations) * 1000, 3),
                'ops_sec' => round($iterations / $clear_time_files, 0),
            ];
        }

        // Redis no-cache (clear + write each time)
        if ($redis_pool) {
            $start = microtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                $redis_pool->clear();
                $item = $redis_pool->getItem($key_redis);
                $item->set(['size' => $payload_size]);
                $redis_pool->save($item);
            }
            $clear_time_redis = microtime(true) - $start;

            $results['Redis (no cache)'] = [
                'total' => $clear_time_redis,
                'avg_ms' => round(($clear_time_redis / $iterations) * 1000, 3),
                'ops_sec' => round($iterations / $clear_time_redis, 0),
            ];
        }
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

// Settings form
$form_vars = [
    'class' => 'elgg-form-settings',
    'action' => elgg_get_current_url(),
    'payload_kb' => $payload_kb,
    'iterations' => $iterations,
    'disable_static' => $disable_static
];

$form = elgg_view_form('admin/server/cache_bench', $form_vars);

// Driver status
$status = [];
if (!$redis_active) {
    $status[] = elgg_echo('cache_bench:redis_inactive') .
        " (redis={$redis_enabled}, servers=" . count($redis_servers) . ")";
}
if (!$file_active) {
    $status[] = elgg_echo('cache_bench:files_inactive');
}
if (!$query_cache_active) {
    $status[] = 'QueryCache: disabled (check db_disable_query_cache)';
}

// Results table
$table_rows = [];
if (!empty($results)) {
    foreach ($results as $backend => $stats) {
        $table_rows[] = elgg_format_element(
            'tr',
            [],
            elgg_format_element('td', [], $backend) .
            elgg_format_element('td', ['style' => 'text-align:right'], "{$payload_kb} KB") .
            elgg_format_element('td', ['style' => 'text-align:right'], number_format($iterations)) .
            elgg_format_element('td', ['style' => 'text-align:right'], sprintf('%.4f', $stats['total'])) .
            elgg_format_element('td', ['style' => 'text-align:right'], sprintf('%.3f', $stats['avg_ms'])) .
            elgg_format_element('td', ['style' => 'text-align:right'], sprintf('%.0f', $stats['ops_sec']))
        );
    }
}

$table = '';
if (!empty($table_rows)) {
    $table = elgg_format_element(
        'table',
        ['class' => 'elgg-table'],
        elgg_format_element(
            'thead',
            [],
            elgg_format_element(
                'tr',
                [],
                elgg_format_element('th', [], 'Backend') .
                elgg_format_element('th', [], 'Payload') .
                elgg_format_element('th', [], 'Iterations') .
                elgg_format_element('th', [], 'Total time, s') .
                elgg_format_element('th', [], 'Avg per op, ms') .
                elgg_format_element('th', [], 'Ops/sec')
            )
        ) .
        elgg_format_element('tbody', [], implode('', $table_rows))
    );
}

$content = elgg_format_element('div', ['class' => 'mbs'], $form);

if (!empty($status)) {
    foreach ($status as $s) {
        $content .= elgg_view_module('info', '', $s);
    }
}

if (!empty($error)) {
    $content .= elgg_view_module('info', 'Benchmark error', $error);
}

if (!empty($table)) {
    $content .= elgg_format_element('h3', [], elgg_echo('cache_bench:results'));
    $content .= $table;

    $static_note = $disable_static
        ? '✅ Fair backend benchmark (static caching DISABLED)'
        : '⚠️ Static caching ENABLED (Phpfastcache RAM layer active)';
    $content .=  elgg_format_element('div', ['class' => 'mtm'], $static_note);

    $content .= elgg_format_element('div', ['class' => 'mtm'], "Test completed at " . date('Y-m-d H:i:s') .
            ". Run multiple times or use external tools (ab, siege) for process-isolated benchmarks.");
}

echo $content;
