<?php

return [
    'mock_server' => [
        'url' => env('MOCK_SERVER_URL', 'https://mwhk-simulation.omts.in'),
        'token' => env('MOCK_SERVER_API_TOKEN', ''),
    ],
    'webhook' => [
        'token' => env('WEBHOOK_TOKEN', 'secret123'),
    ],
];
