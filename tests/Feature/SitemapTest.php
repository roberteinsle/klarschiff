<?php

use App\Models\LegalSetting;
use App\Services\Legal\LegalPages;

beforeEach(function () {
    config(['app.url' => 'https://klarschiff.example.com']);
});

/**
 * @return array<string, string|null> lastmod by URL
 */
function sitemapEntries(string $xml): array
{
    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();
    expect($document->documentElement->namespaceURI)->toBe('http://www.sitemaps.org/schemas/sitemap/0.9');

    $entries = [];
    foreach ($document->getElementsByTagName('url') as $url) {
        $entries[$url->getElementsByTagName('loc')->item(0)->textContent] =
            $url->getElementsByTagName('lastmod')->item(0)?->textContent;
    }

    return $entries;
}

it('lists only the landing page while the operator details are missing', function () {
    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    expect(sitemapEntries($response->getContent()))->toBe(['https://klarschiff.example.com/' => null, 'https://klarschiff.example.com/einladung' => null]);
});

it('lists the legal pages with their last change once they exist', function () {
    app(LegalPages::class)->save([
        'operator' => 'Erika Mustermann Ferienwohnungen',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'kontakt@example.com',
        'log_retention_days' => 14,
    ]);
    $lastmod = LegalSetting::query()->sole()->updated_at->toAtomString();

    expect(sitemapEntries($this->get('/sitemap.xml')->assertOk()->getContent()))->toBe([
        'https://klarschiff.example.com/' => null,
        'https://klarschiff.example.com/einladung' => null,
        'https://klarschiff.example.com/impressum' => $lastmod,
        'https://klarschiff.example.com/datenschutz' => $lastmod,
    ]);
});

it('names the sitemap in robots.txt and still allows crawling', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nDisallow:\n\nSitemap: https://klarschiff.example.com/sitemap.xml\n");

    // A static file would be served by nginx and hide the route.
    expect(file_exists(public_path('robots.txt')))->toBeFalse();
});

it('takes the host from APP_URL, not from the request', function (string $path) {
    $this->get('https://evil.example.org'.$path)
        ->assertOk()
        ->assertSee('https://klarschiff.example.com/', false)
        ->assertDontSee('evil.example.org', false);
})->with(['/sitemap.xml', '/robots.txt', '/llms.txt']);

it('rate limits the files', function (string $path) {
    for ($i = 0; $i < 60; $i++) {
        $this->get($path)->assertOk();
    }

    $this->get($path)->assertTooManyRequests();
})->with(['/sitemap.xml', '/robots.txt', '/llms.txt']);

it('summarises the app for AI assistants in llms.txt', function () {
    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee("# Klarschiff\n\n> Klarschiff ist eine Web-App", false)
        ->assertSee('### Was kostet Klarschiff?', false)
        ->assertSee('(https://klarschiff.example.com/)', false)
        ->assertSee('('.config('landing.server_guide_url').')', false)
        ->assertDontSee('/impressum', false);

    // A static file would be served by nginx and hide the route.
    expect(file_exists(public_path('llms.txt')))->toBeFalse();
});
