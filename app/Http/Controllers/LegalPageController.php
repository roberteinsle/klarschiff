<?php

namespace App\Http\Controllers;

use App\Services\Legal\LegalPages;
use Illuminate\View\View;

/**
 * Public imprint (/impressum) and privacy policy (/datenschutz). 404 until the operator
 * details are filled in under admin → Rechtliches.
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

    private function show(string $kind): View
    {
        abort_unless($this->legal->isComplete(), 404);

        return view('legal.show', [
            'title' => $this->legal->title($kind),
            'html' => $this->legal->html($kind),
        ]);
    }
}
