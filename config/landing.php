<?php

// Public landing page (resources/views/landing.blade.php). Imprint and privacy policy are
// maintained in the admin area (Rechtliches), never in the repository.
return [
    'source_url' => env('LANDING_SOURCE_URL', 'https://github.com/roberteinsle/klarschiff'),
    // Shared guide for server and Coolify; install_url covers only what is specific to this app.
    'server_guide_url' => env('LANDING_SERVER_GUIDE_URL', 'https://www.einsle.com/selbst-hosten'),
    'install_url' => env('LANDING_INSTALL_URL', 'https://github.com/roberteinsle/klarschiff/wiki/Installation'),
];
