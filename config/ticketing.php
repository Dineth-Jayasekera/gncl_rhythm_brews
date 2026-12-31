<?php

return [
    // SMTP credentials live ONLY in environment variables (.env), never in the database.
    'smtp' => [
        'host' => env('MAIL_HOST', 'localhost'),
        'port' => (int) env('MAIL_PORT', 587),
        'username' => env('MAIL_USERNAME'),
        'password' => env('MAIL_PASSWORD'),
        'encryption' => env('MAIL_ENCRYPTION', 'tls'), // tls | ssl | none
        'from_address' => env('MAIL_FROM_ADDRESS', 'tickets@example.com'),
        'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Ticketing')),
    ],

    'qr_size' => 300,
    'ticket_prefix' => 'LCG',
];
