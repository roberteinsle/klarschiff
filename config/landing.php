<?php

// Public landing page (resources/views/landing.blade.php). Imprint and privacy policy are
// maintained in the admin area (Rechtliches), never in the repository.
return [
    'source_url' => env('LANDING_SOURCE_URL', 'https://github.com/roberteinsle/klarschiff'),
    'install_url' => env('LANDING_INSTALL_URL', 'https://github.com/roberteinsle/klarschiff/wiki/Installation'),
];
