<?php

return [
    // The default mailer used to send messages when no other mailer is
    // explicitly named. Mailtrap's sandbox SMTP is the 'smtp' mailer below.
    'default' => env('MAIL_MAILER', 'smtp'),

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', 'sandbox.smtp.mailtrap.io'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => ['smtp', 'log'],
        ],
    ],

    // Used as the "from" address/name for outgoing mail when a message
    // doesn't explicitly set its own.
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'notifications@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Notification Fanout Service'),
    ],
];
