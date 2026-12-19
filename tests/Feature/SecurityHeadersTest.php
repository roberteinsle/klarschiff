<?php

beforeEach(function () {
    $this->withoutVite();
});

it('sends a content security policy', function () {
    $csp = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'");
});

it('allows blob workers so file upload previews render', function () {
    // FilePond draws image previews (e.g. the avatar on the profile page)
    // in a web worker created from a blob: URL.
    $csp = $this->get('/')->headers->get('Content-Security-Policy');

    expect($csp)->toContain("worker-src 'self' blob:");
});
