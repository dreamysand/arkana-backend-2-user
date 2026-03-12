<?php
return [
    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'broadcasting/auth',
        'midtrans/callback'
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'http://localhost:4173',
        'http://localhost:3000',
        'https://*.ngrok-free.app',
    ],

    'allowed_headers' => ['*'],

    'supports_credentials' => true,
];
