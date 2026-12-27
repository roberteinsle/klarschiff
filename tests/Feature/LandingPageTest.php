<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the landing page to guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Klar Schiff für den nächsten Gast.')
        ->assertSee('Eine Registrierung ist noch nicht möglich.')
        ->assertSee('images/social-preview.png', false);
});

it('promises no message to the landlord while notifications do not exist', function () {
    $this->get('/')->assertSee('Das sieht der Vermieter in Klarschiff')->assertDontSee('Diese Nachricht bekommt');
});

it('starts with the navy hero, other public pages keep the light header', function () {
    $this->get('/')
        ->assertSee('<header class="on-navy bg-navy text-on-navy">', false)
        ->assertSee('fill-navy-soft', false);

    expect(view('components.layouts.public', ['title' => 'Test', 'slot' => ''])->render())
        ->not->toContain('on-navy bg-navy');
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

it('rate limits the landing page', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get('/')->assertOk();
    }

    $this->get('/')->assertTooManyRequests();
});
