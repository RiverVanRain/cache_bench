<?php

echo elgg_view_field([
    '#type' => 'fieldset',
    'fields' => [
        [
            '#type' => 'select',
            '#label' => elgg_echo('cache_bench:payload_size'),
            'name' => 'payload_kb',
            'value' => (int) elgg_extract('payload_kb', $vars, 1),
            'options' => [
                1 => '1 KB',
                10 => '10 KB',
                50 => '50 KB',
                100 => '100 KB',
            ],
        ],
        [
            '#type' => 'number',
            '#label' => elgg_echo('cache_bench:iterations'),
            'name' => 'iterations',
            'value' => (int) elgg_extract('iterations', $vars, 20000),
            'min' => 1000,
            'max' => 100000,
        ],
        [
            '#type' => 'checkbox',
            '#label' => elgg_echo('cache_bench:disable_static'),
            '#help' => elgg_echo('cache_bench:static_caching'),
            'name' => 'disable_static',
            'value' => 1,
            'checked' => (bool) elgg_extract('disable_static', $vars),
            'switch' => true,
        ],
    ],
]);

$footer = elgg_view_field([
    '#type' => 'submit',
    'text' => elgg_echo('submit'),
]);

elgg_set_form_footer($footer);
