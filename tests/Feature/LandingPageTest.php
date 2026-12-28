<?php

use App\Models\User;
use App\Services\Legal\LegalPages;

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

/**
 * @return array<string, array<string, mixed>> Schema.org nodes by type
 */
function landingSchema(string $html): array
{
    expect(preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches))->toBe(1);
    $data = json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR);
    expect($data['@context'])->toBe('https://schema.org');

    return array_column($data['@graph'], null, '@type');
}

it('describes itself with Schema.org data that matches the visible questions', function () {
    config(['app.url' => 'https://klarschiff.example.com']);
    $response = $this->get('/')->assertOk();
    $schema = landingSchema($response->getContent());

    expect(array_keys($schema))->toBe(['WebSite', 'WebApplication', 'FAQPage'])
        ->and($schema['WebApplication']['url'])->toBe('https://klarschiff.example.com/')
        ->and($schema['WebApplication'])->not->toHaveKeys(['offers', 'aggregateRating'])
        ->and($schema['FAQPage']['mainEntity'])->not->toBeEmpty();

    foreach ($schema['FAQPage']['mainEntity'] as $item) {
        $response->assertSeeText($item['name'])->assertSeeText($item['acceptedAnswer']['text']);
    }
});

it('names the operator in the Schema.org data without breaking out of the script', function () {
    app(LegalPages::class)->save([
        'operator' => 'Muster </script><b>& Co',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'kontakt@example.com',
        'log_retention_days' => 14,
    ]);
    $response = $this->get('/')->assertDontSee('</script><b>', false);

    expect(landingSchema($response->getContent())['Organization']['name'])->toBe('Muster </script><b>& Co');
});

it('has one main heading, a description and a link preview on every public page', function (string $path) {
    config(['app.url' => 'https://klarschiff.example.com']);
    app(LegalPages::class)->save([
        'operator' => 'Erika Mustermann Ferienwohnungen',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'kontakt@example.com',
        'log_retention_days' => 14,
        'terms_published' => true,
    ]);
    $html = $this->get('https://evil.example.org'.$path)->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<meta name="description" content="')
        ->toContain('<link rel="canonical" href="https://klarschiff.example.com'.$path.'">')
        ->toContain('<meta property="og:description" content="')
        ->toContain('<meta property="og:image" content="https://klarschiff.example.com/images/social-preview.png">')
        ->not->toContain('noindex');
})->with(['/', '/impressum', '/datenschutz', '/nutzungsbedingungen']);
