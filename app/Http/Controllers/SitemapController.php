<?php

namespace App\Http\Controllers;

use App\Services\Legal\LegalPages;
use Illuminate\Http\Response;

/**
 * /sitemap.xml and /robots.txt for search engines. Both are generated, so they follow the
 * address of the installation. The host comes only from APP_URL, never from the request.
 */
class SitemapController extends Controller
{
    public function sitemap(LegalPages $legal): Response
    {
        $pages = [['url' => $this->absoluteUrl('home'), 'lastmod' => null]];

        // Both legal pages answer 404 until the operator details are complete.
        if ($legal->isComplete()) {
            $lastmod = $legal->updatedAt()?->toAtomString();
            $pages[] = ['url' => $this->absoluteUrl('legal.imprint'), 'lastmod' => $lastmod];
            $pages[] = ['url' => $this->absoluteUrl('legal.privacy'), 'lastmod' => $legal->updatedAt(LegalPages::PRIVACY)?->toAtomString()];

            if ($legal->termsPublished()) {
                $pages[] = ['url' => $this->absoluteUrl('legal.terms'), 'lastmod' => $lastmod];
            }
        }

        return response()
            ->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow:', '', 'Sitemap: '.$this->absoluteUrl('sitemap')];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function absoluteUrl(string $route): string
    {
        return rtrim((string) config('app.url'), '/').route($route, absolute: false);
    }
}
