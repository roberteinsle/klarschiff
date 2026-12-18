<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the landing page to guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Klar Schiff für den nächsten Gast.')
        ->assertSee('Eine Registrierung ist noch nicht möglich.')
        ->assertSee('images/social-preview.png', false);
});

it('links guests to the sign-in page', function () {
    $this->get('/')->assertSee(route('login'), false)->assertSee('Anmelden');
});

it('links signed-in users into the app instead', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee(route('start'), false)
        ->assertSee('Zur App');
});

it('offers no registration', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Registrieren')
        ->assertDontSee('Konto erstellen');
});

it('loads no external fonts or scripts', function () {
    $html = $this->get('/')->getContent();

    expect($html)
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.bunny.net')
        ->not->toContain('cdn.');
});

it('links imprint and privacy only when configured', function () {
    $this->get('/')
        ->assertDontSee('Impressum')
        ->assertDontSee('Datenschutz');

    config([
        'landing.imprint_url' => 'https://example.com/impressum',
        'landing.privacy_url' => 'https://example.com/datenschutz',
    ]);

    $this->get('/')
        ->assertSee('https://example.com/impressum', false)
        ->assertSee('https://example.com/datenschutz', false);
});

it('rate limits the landing page', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get('/')->assertOk();
    }

    $this->get('/')->assertTooManyRequests();
});
