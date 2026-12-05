<?php

use Illuminate\Support\Str;

return [
    'default' => env('DB_CONNECTION', 'mongodb'),
    'connections' => [
        'mongodb' => [
            'driver' => 'mongodb',
            'dsn' => env('DB_URI', 'mongodb://127.0.0.1:27017'),
            'database' => env('DB_DATABASE', 'cmr_inbox'),
            'options' => [
                'appName' => env('APP_NAME', 'CRM Inbox'),
            ],
        ],
    ],
    'migrations' => 'migrations',
];
