<?php

return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'type'     => 'mysql',
            'hostname' => env('DB_HOST', '127.0.0.1'),
            'database' => env('DB_DATABASE', 'novel_reader'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'hostport' => env('DB_PORT', '3306'),
            'charset'  => env('DB_CHARSET', 'utf8mb4'),
            'prefix'   => env('DB_PREFIX', ''),
            'debug'    => env('APP_DEBUG', true),
        ],
    ],
];
