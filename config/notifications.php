<?php

return [
    // Maps a channel name (as used in API payloads) to the provider class
    // responsible for actually delivering it. Adding a new channel is just
    // adding one line here + implementing ProviderInterface.
    'channels' => [
        'in_app' => \App\Services\Providers\InAppProvider::class,
        'email' => \App\Services\Providers\FakeEmailProvider::class,
    ],

    // Retry policy for delivery jobs. `max_attempts` is the total number of
    // tries (including the first) before a delivery is marked dead_letter.
    // `backoff` (seconds) grows between attempts to avoid hammering a
    // struggling provider.
    'retry' => [
        'max_attempts' => 5,
        'backoff' => [10, 30, 60, 120, 300],
    ],
];
