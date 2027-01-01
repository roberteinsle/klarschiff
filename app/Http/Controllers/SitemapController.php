<?php

namespace App\Http\Controllers;

use App\Services\LandingContent;
use App\Services\Legal\LegalPages;
use App\Support\PublicUrl;
use Illuminate\Http\Response;

/**
 * /sitemap.xml and /robots.txt for search engines, /llms.txt for AI assistants. All are generated, so they follow the
 * address of the installation. The host comes only from APP_URL, never from the request.
 */
class SitemapController extends Controller
{
    public function sitemap(LegalPages $legal, LandingContent $content): Response
    {
        $pages = [['url' => PublicUrl::route('home'), 'lastmod' => null]];

        if ($content->registrationLabel() !== null) {
            $pages[] = ['url' => PublicUrl::route('invitation.create'), 'lastmod' => null];
        }

        // Both legal pages answer 404 until the operator details are complete.
        if ($legal->isComplete()) {
            $lastmod = $legal->updatedAt()?->toAtomString();
            $pages[] = ['url' => PublicUrl::route('legal.imprint'), 'lastmod' => $lastmod];
            $pages[] = ['url' => PublicUrl::route('legal.privacy'), 'lastmod' => $legal->updatedAt(LegalPages::PRIVACY)?->toAtomString()];

            if ($legal->termsPublished()) {
                $pages[] = ['url' => PublicUrl::route('legal.terms'), 'lastmod' => $legal->updatedAt(LegalPages::TERMS)?->toAtomString()];
            }
        }

        return response()
            ->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow:', '', 'Sitemap: '.PublicUrl::route('sitemap')];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function llms(LandingContent $content): Response
    {
        return response($content->llmsText())
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
