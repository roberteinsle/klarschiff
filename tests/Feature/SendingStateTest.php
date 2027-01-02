<?php

use Illuminate\Support\Facades\File;

// Small links that lead straight to another page; a tick and a photo have their own state.
const FORMS_WITHOUT_SENDING_TEXT = ["route('logout')", "route('impersonation.stop')", 'data-check-form', 'data-photo-form', 'data-confirm='];

it('tells people on every form that their tap has arrived', function () {
    $missing = [];
    $checked = 0;

    foreach (File::allFiles(resource_path('views')) as $file) {
        preg_match_all('/<form\b.*?<\/form>/s', $file->getContents(), $forms);

        foreach ($forms[0] as $form) {
            if (str($form)->contains(FORMS_WITHOUT_SENDING_TEXT)) {
                continue;
            }

            $checked++;

            if (! str_contains($form, 'data-sending-text=')) {
                $missing[] = $file->getRelativePathname();
            }
        }
    }

    expect($checked)->toBeGreaterThan(5)
        ->and($missing)->toBe([]);
});

it('loads the script for the sending state', function (string $url) {
    $this->get($url)->assertOk()->assertSee('data-sending-text=', false)->assertSee('/assets/sending-', false);
})->with(['/anmelden', '/einladung']);
