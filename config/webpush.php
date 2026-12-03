<?php

return [
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', env('APP_URL', 'mailto:admin@localhost')),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],
    'reminder_minutes_before' => (int) env('CHECKOUT_REMINDER_MINUTES_BEFORE', 10),
];
