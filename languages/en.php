<?php

return [
    'admin:server:cache_bench' => '🧪 Cache benchmark (Redis/Files/QueryCache)',

    'cache_bench:title' => 'Cache speed comparison',
    'cache_bench:redis_inactive' => '❌ Redis is not active or not configured',
    'cache_bench:files_inactive' => '❌ File cache is not available (no cacheroot)',

    'cache_bench:static_caching' => 'Disables Phpfastcache RAM layer to measure raw backend performance',
    'cache_bench:disable_static' => 'Disable (fair backend benchmark)',
    'cache_bench:payload_size' => 'Payload size',
    'cache_bench:kb' => 'KB',

    'cache_bench:results' => 'Results',
    'cache_bench:backend' => 'Backend',
    'cache_bench:payload' => 'Payload',
    'cache_bench:iterations' => 'Iterations',
    'cache_bench:total_time' => 'Total time, s',
    'cache_bench:avg_time' => 'Average/op, ms',
    'cache_bench:ops_sec' => 'Ops/sec',
];
