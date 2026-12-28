<?php

namespace App\Http\Controllers;

use App\Services\Legal\LegalPages;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public imprint (/impressum), privacy policy (/datenschutz) and terms (/nutzungsbedingungen).
 * 404 until the operator details are filled in under admin → Rechtliches; the terms also until
 * a platform admin publishes them. Platform admins can read the draft before.
 */
class LegalPageController extends Controller
{
    public function __construct(private LegalPages $legal) {}

    public function imprint(): View
    {
        return $this->show(LegalPages::IMPRINT);
    }

    public function privacy(): View
    {
        return $this->show(LegalPages::PRIVACY);
    }

    public function terms(Request $request): View
    {
        $published = $this->legal->termsPublished();

        abort_unless($published || $request->user()?->isSuperAdmin(), 404);

        return $this->show(LegalPages::TERMS, draft: ! $published);
    }

    private function show(string $kind, bool $draft = false): View
    {
        abort_unless($this->legal->isComplete(), 404);

        return view('legal.show', [
            'title' => $this->legal->title($kind),
            'description' => $this->legal->description($kind),
            'html' => $this->legal->html($kind),
            'draft' => $draft,
        ]);
    }
}
