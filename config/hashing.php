<?php

return [
    'default' => env('HASH_DRIVER', 'bcrypt'),

    'bcrypt' => [
        'driver' => 'bcrypt',
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => (bool) env('HASH_VERIFY', false),
    ],

    'argon' => [
        'driver' => 'argon2id',
        'memory' => (int) env('ARGON_MEMORY', 65536),
        'threads' => (int) env('ARGON_THREADS', 1),
        'time' => (int) env('ARGON_TIME', 4),
        'verify' => true,
    ],
];
