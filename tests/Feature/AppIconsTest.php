<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * iOS draws a letter of the page title as home screen icon when a page has no
 * apple-touch-icon, so every entry point must link it.
 */
it('links the home screen icon and manifest on every layout', function (string $url, ?string $role) {
    if ($role !== null) {
        $this->actingAs(User::factory()->{$role}()->create());
    }

    $this->get($url)
        ->assertOk()
        ->assertSee('icons/apple-touch-icon.png', false)
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('<meta name="apple-mobile-web-app-title" content="Klarschiff">', false);
})->with([
    'landing page' => ['/', null],
    'sign-in page' => ['/anmelden', null],
    'admin panel' => ['/admin', 'superAdmin'],
]);

it('ships a manifest with the brand icons', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['name'])->toBe('Klarschiff')
        ->and($manifest['display'])->toBe('standalone');

    foreach ($manifest['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }
});
