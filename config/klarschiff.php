<?php

return [
    // First platform admin. Gets an account on the first login-link request.
    'admin_email' => env('ADMIN_EMAIL'),

    'magic_link' => [
        // Minutes a login link stays valid (standard: at most 15).
        'ttl' => 15,
    ],

    'avatars' => [
        'disk' => 'local',
        'directory' => 'avatars',
        'max_kb' => 2048,
    ],
];
