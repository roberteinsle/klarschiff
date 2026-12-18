<?php

// Public landing page (resources/views/landing.blade.php).
// Imprint and privacy policy are operator data: set them per installation, never in the repository.
return [
    'source_url' => env('LANDING_SOURCE_URL', 'https://github.com/roberteinsle/klarschiff'),
    'imprint_url' => env('LANDING_IMPRINT_URL'),
    'privacy_url' => env('LANDING_PRIVACY_URL'),
];
