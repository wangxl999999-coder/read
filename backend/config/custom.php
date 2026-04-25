<?php

return [
    'jwt' => [
        'secret' => env('JWT_SECRET', 'novel_reader_jwt_secret_key_2024'),
        'expire' => 7 * 24 * 60 * 60,
        'alg'    => 'HS256',
    ],
    'upload' => [
        'path' => runtime_path('uploads'),
        'size' => 10 * 1024 * 1024,
        'ext'  => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],
    'pagination' => [
        'default_size' => 20,
        'max_size'     => 100,
    ],
];
