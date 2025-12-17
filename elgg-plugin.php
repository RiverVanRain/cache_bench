<?php

return [
    'plugin' => [
        'name' => 'Cache Bench',
        'version' => '1.0',
    ],

    'events' => [
        'register' => [
            'menu:admin_header' => [
                \wZm\CacheBench\Menus\AdminHeader::class => [],
            ],
        ],
    ],
];
