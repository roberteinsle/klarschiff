<?php

return [
    // First platform admin. Gets an account on the first login-link request.
    'admin_email' => env('ADMIN_EMAIL'),

    'magic_link' => [
        // Minutes a login link stays valid (standard: at most 15).
        'ttl' => 15,
        // Login links one address can request within 24 hours.
        'max_per_day' => 20,
    ],

    'invitations' => [
        // Days an invitation or confirmation link stays valid; unconfirmed requests are deleted then.
        'valid_days' => 7,
        // Declined, accepted and expired requests are deleted after this many days.
        'retention_days' => 30,
        // Requests the whole installation takes within 24 hours.
        'max_per_day' => 50,
    ],

    'avatars' => [
        'disk' => 'local',
        'directory' => 'avatars',
        'max_kb' => 2048,
    ],

    'checklists' => [
        'disk' => 'local',
        // Reference photos of the template (target state).
        'reference_directory' => 'checklists/reference',
        // Photos the cleaners take while ticking items.
        'photo_directory' => 'checklists/photos',
        'max_kb' => 8192,
        // Limits for importing a checklist (text file or ZIP with photos).
        'import_max_items' => 300,
        'import_max_kb' => 51200,
        'import_max_files' => 120,
    ],
];
