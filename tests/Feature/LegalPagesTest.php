<?php

use App\Filament\Pages\ManageLegal;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\LegalSetting;
use App\Models\User;
use App\Services\Legal\LegalPages;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

function legalDetails(array $overrides = []): array
{
    return [
        'operator' => 'Erika Mustermann Ferienwohnungen',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'kontakt@example.com',
        'phone' => '030 / 123 456-0',
        'log_retention_days' => 14,
        ...$overrides,
    ];
}

describe('public pages', function () {
    it('hides imprint, privacy policy and footer links until the details are filled in', function () {
        $this->get('/impressum')->assertNotFound();
        $this->get('/datenschutz')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('/impressum', false)->assertDontSee('/datenschutz', false);
        $this->get('/anmelden')->assertOk()->assertDontSee('/impressum', false);
    });

    it('shows the imprint with the operator details', function () {
        app(LegalPages::class)->save(legalDetails());

        $this->get('/impressum')
            ->assertOk()
            ->assertSee('Impressum')
            ->assertSee('Angaben gemäß § 5 DDG')
            ->assertSee('Erika Mustermann Ferienwohnungen')
            ->assertSee('Musterstraße 1')
            ->assertSee('href="mailto:kontakt@example.com"', false)
            ->assertSee('href="tel:+49301234560"', false)
            ->assertSee('+49 30 123 456 0');
    });

    it('shows the privacy policy with the operator and retention', function () {
        app(LegalPages::class)->save(legalDetails(['log_retention_days' => 7, 'hoster' => 'Beispiel Hosting GmbH']));

        $this->get('/datenschutz')
            ->assertOk()
            ->assertSee('Datenschutzerklärung')
            ->assertSee('Erika Mustermann Ferienwohnungen')
            ->assertSee('Beispiel Hosting GmbH')
            ->assertSee('spätestens 7 Tagen')
            ->assertSee('Stand:');
    });

    it('links both pages from the landing page and the login page once filled in', function () {
        app(LegalPages::class)->save(legalDetails());

        $this->get('/')->assertSee(route('legal.imprint'), false)->assertSee(route('legal.privacy'), false);
        $this->get('/anmelden')->assertSee(route('legal.imprint'), false)->assertSee(route('legal.privacy'), false);
    });

    it('names what the app really processes, with continuous section numbers', function () {
        app(LegalPages::class)->save(legalDetails());

        $html = $this->get('/datenschutz')
            ->assertOk()
            ->assertSee('Cloudflare, Inc.')
            ->assertSee('Schichten und Checklisten')
            ->assertSee('Zugang für KI-Assistenten')
            ->getContent();

        preg_match_all('/<h2>(\d+)\. /', $html, $numbers);
        expect(array_map(intval(...), $numbers[1]))->toBe(range(1, 15));
    });

    it('leaves Cloudflare out when the operator does not use it', function () {
        app(LegalPages::class)->save(legalDetails(['cloudflare' => false]));

        $this->get('/datenschutz')->assertOk()->assertDontSee('Cloudflare')->assertSee('4. Server-Logfiles');
    });

    it('dates the privacy policy at least with the last change of its wording', function () {
        app(LegalPages::class)->save(legalDetails());
        LegalSetting::query()->toBase()->update(['updated_at' => '2026-12-18 10:00:00']);
        app()->forgetInstance(LegalPages::class);

        $this->get('/datenschutz')->assertSee('Stand: 28. Dezember 2026');
        $this->get('/impressum')->assertOk();
    });

    it('shows the terms only to platform admins until they are published', function () {
        $company = Company::factory()->create();
        app(LegalPages::class)->save(legalDetails());

        $this->get('/nutzungsbedingungen')->assertNotFound();
        $this->get('/')->assertDontSee('/nutzungsbedingungen', false);
        $this->actingAs(User::factory()->for($company)->companyAdmin()->create())->get('/nutzungsbedingungen')->assertNotFound();
        $this->actingAs(User::factory()->superAdmin()->create())->get('/nutzungsbedingungen')
            ->assertOk()
            ->assertSee('Entwurf')
            ->assertSee('Erika Mustermann Ferienwohnungen');
    });

    it('shows and links the published terms', function () {
        app(LegalPages::class)->save(legalDetails(['terms_published' => true, 'terms_extra' => '<b>Zusatz</b>']));

        $this->get('/nutzungsbedingungen')->assertOk()->assertDontSee('Entwurf')->assertDontSee('<b>Zusatz</b>', false);
        $this->get('/anmelden')->assertSee(route('legal.terms'), false);
        $this->get('/sitemap.xml')->assertSee('/nutzungsbedingungen', false);
    });

    it('links the legal pages in the admin area', function () {
        app(LegalPages::class)->save(legalDetails());

        $this->actingAs(User::factory()->for(Company::factory())->companyAdmin()->create())->get('/admin')
            ->assertOk()
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.imprint'), false);
    });

    it('escapes HTML and drops unsafe links in values and own texts', function () {
        app(LegalPages::class)->save(legalDetails([
            'operator' => '<script>alert(1)</script> GmbH',
            'imprint_extra' => "## Bildnachweise\n\n<img src=x onerror=alert(1)>\n\n[Klick](javascript:alert(1))",
        ]));

        $html = $this->get('/impressum')->assertOk()->getContent();

        expect($html)
            ->not->toContain('<script>alert(1)</script>')
            ->not->toContain('<img src=x')
            ->not->toContain('javascript:alert')
            ->toContain('&lt;script&gt;')
            ->toContain('<h2>Bildnachweise</h2>');
    });

    it('rate limits the legal pages', function () {
        app(LegalPages::class)->save(legalDetails());

        for ($i = 0; $i < 60; $i++) {
            $this->get('/impressum')->assertOk();
        }

        $this->get('/impressum')->assertTooManyRequests();
    });
});

describe('saving the details', function () {
    it('validates required fields, e-mail and lengths', function (array $input) {
        app(LegalPages::class)->save(legalDetails($input));
    })->with([
        'no operator' => [['operator' => '']],
        'no street' => [['street' => '']],
        'invalid e-mail' => [['email' => 'keine-adresse']],
        'too long' => [['operator' => str_repeat('a', 201)]],
        'retention out of range' => [['log_retention_days' => 0]],
    ])->throws(ValidationException::class);

    it('drops unknown keys and keeps one row', function () {
        app(LegalPages::class)->save(legalDetails(['is_admin' => true]));
        app(LegalPages::class)->save(legalDetails(['operator' => 'Neuer Name']));

        expect(LegalSetting::count())->toBe(1)
            ->and(LegalSetting::first()->details)->not->toHaveKey('is_admin')
            ->and(LegalSetting::first()->details['operator'])->toBe('Neuer Name');
    });

    it('writes changes to the activity log', function () {
        app(LegalPages::class)->save(legalDetails());

        expect(ActivityLog::where('subject_type', (new LegalSetting)->getMorphClass())->count())->toBe(1);
    });
});

describe('admin page', function () {
    it('is only for platform admins', function () {
        $company = Company::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/rechtliches')->assertOk();
        $this->actingAs(User::factory()->for($company)->companyAdmin()->create())->get('/admin/rechtliches')->assertForbidden();
        $this->actingAs(User::factory()->for($company)->cleaner()->create())->get('/admin/rechtliches')->assertForbidden();
    });

    it('saves the details from the form', function () {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageLegal::class)
            ->fillForm(legalDetails())
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(LegalPages::class)->isComplete())->toBeTrue();
        $this->get('/impressum')->assertOk()->assertSee('Erika Mustermann Ferienwohnungen');
    });

    it('rejects an incomplete form', function () {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageLegal::class)
            ->fillForm(legalDetails(['operator' => '', 'email' => 'keine-adresse']))
            ->call('save')
            ->assertHasFormErrors(['operator' => 'required', 'email' => 'email']);

        expect(LegalSetting::count())->toBe(0);
    });
});
