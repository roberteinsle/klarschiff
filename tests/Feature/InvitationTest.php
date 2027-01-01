<?php

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Enums\UserRole;
use App\Mail\InvitationMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\MagicLinkMail;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Services\Legal\LegalPages;
use App\Services\Registration\InvitationService;
use App\Services\Registration\RegistrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
    Mail::fake();
    config(['app.url' => 'https://klarschiff.example.com']);
    $this->admin = User::factory()->superAdmin()->create(['email' => 'admin@example.com']);
});

/**
 * @param  array<string, mixed>  $data
 */
function askForInvitation(array $data = []): TestResponse
{
    return test()->post('/einladung', [
        'first_name' => 'Erika',
        'last_name' => 'Mustermann',
        'email' => 'erika@example.com',
        'phone' => '+49 (0)171 / 123-456',
        'message' => 'Vom Sommerfest.',
        ...$data,
    ]);
}

function setRegistrationMode(RegistrationMode $mode, ?string $name = null): void
{
    app(RegistrationSettings::class)->save(test()->admin, ['mode' => $mode->value, 'inviter_name' => $name]);
}

function openInvitation(): string
{
    $token = bin2hex(random_bytes(32));
    InvitationRequest::factory()->invited($token)->create(['email' => 'erika@example.com', 'phone' => '0171 123456']);

    return $token;
}

describe('asking', function () {
    it('stores the request and mails only active platform admins', function () {
        User::factory()->companyAdmin()->create();
        User::factory()->superAdmin()->inactive()->create();

        askForInvitation(['email' => ' Erika@Example.com '])->assertRedirect('/einladung')->assertSessionHas('invitation_requested');

        $request = InvitationRequest::query()->sole();
        expect($request->email)->toBe('erika@example.com')
            ->and($request->status)->toBe(InvitationStatus::Pending)
            ->and($request->token_hash)->toBeNull();
        Mail::assertSentCount(1);
        Mail::assertSent(InvitationRequestedMail::class, fn (InvitationRequestedMail $mail) => $mail->hasTo('admin@example.com')
            && $mail->url === 'https://klarschiff.example.com/admin/einladungen');
        expect(User::query()->where('email', 'erika@example.com')->exists())->toBeFalse();

        $this->get('/einladung')->assertSee('Danke, das ist angekommen.');
    });

    it('asks with the name from the settings, never with a built-in one', function () {
        $this->get('/einladung')->assertSee('Woher kennen wir uns?');
        setRegistrationMode(RegistrationMode::Invite, 'Max');
        $this->get('/einladung')->assertSee('Woher kennst du Max?')->assertDontSee('persönlich');
    });

    it('checks every field and keeps what was typed', function (array $data, string $field) {
        $this->from('/einladung');
        askForInvitation($data)->assertRedirect('/einladung')->assertSessionHasErrors($field)->assertSessionHasInput('last_name');
        expect(InvitationRequest::query()->count())->toBe(0);
    })->with([
        'no first name' => [['first_name' => ''], 'first_name'],
        'link in the name' => [['first_name' => '[Klick](https://evil.example)'], 'first_name'],
        'markup in the name' => [['first_name' => '<b>Erika</b>'], 'first_name'],
        'array' => [['first_name' => ['x']], 'first_name'],
        'bad address' => [['email' => 'erika'], 'email'],
        'address as array' => [['email' => ['x']], 'email'],
        'words as phone' => [['phone' => 'ruf an'], 'phone'],
        'no text' => [['message' => ''], 'message'],
        'long text' => [['message' => str_repeat('a', 1001)], 'message'],
    ]);

    it('needs no phone number', function () {
        askForInvitation(['phone' => ''])->assertSessionHasNoErrors();
        expect(InvitationRequest::query()->sole()->phone)->toBeNull();
    });

    it('keeps one open request per address', function () {
        askForInvitation();
        askForInvitation();
        expect(InvitationRequest::query()->count())->toBe(1);
        Mail::assertSentCount(1);
    });

    it('answers the same for an address with an account and sends a login link there', function () {
        User::factory()->create(['email' => 'erika@example.com']);

        $known = askForInvitation();
        $unknown = askForInvitation(['email' => 'neu@example.com']);

        expect($known->headers->get('Location'))->toBe($unknown->headers->get('Location'));
        expect(InvitationRequest::query()->pluck('email')->all())->toBe(['neu@example.com']);
        Mail::assertSent(MagicLinkMail::class, 1);
    });

    it('ignores bots that fill in the hidden field', function () {
        askForInvitation(['website' => 'https://spam.example'])->assertRedirect('/einladung');
        expect(InvitationRequest::query()->count())->toBe(0);
        Mail::assertNothingSent();
    });

    it('limits requests per address', function () {
        for ($i = 0; $i < 5; $i++) {
            askForInvitation()->assertRedirect();
        }
        askForInvitation()->assertTooManyRequests();
    });

    it('limits requests of the whole installation', function () {
        config(['klarschiff.invitations.max_per_day' => 1]);
        askForInvitation()->assertRedirect();
        askForInvitation(['email' => 'max@example.com'])->assertTooManyRequests();
    });
});

describe('modes', function () {
    it('has no form while closed, but sent invitations still work', function () {
        $token = openInvitation();
        setRegistrationMode(RegistrationMode::Closed);

        $this->get('/einladung')->assertNotFound();
        askForInvitation()->assertNotFound();
        $this->get('/einladung/'.$token)->assertOk();
    });

    it('sends the link straight away when open', function () {
        setRegistrationMode(RegistrationMode::Open);
        $this->get('/einladung')->assertSee('Konto anlegen')->assertDontSee('Woher');

        askForInvitation(['message' => 'wird verworfen']);

        expect(InvitationRequest::query()->sole())
            ->status->toBe(InvitationStatus::Invited)
            ->message->toBeNull();
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo('erika@example.com'));
        Mail::assertNotSent(InvitationRequestedMail::class);
        expect(User::query()->where('email', 'erika@example.com')->exists())->toBeFalse();

        // Asking again replaces the link.
        askForInvitation();
        expect(InvitationRequest::query()->count())->toBe(1);
    });
});

describe('accepting', function () {
    it('creates an own company and its admin, once', function () {
        Company::factory()->create(['slug' => 'muster-ferien']);
        $token = openInvitation();

        $this->get('/einladung/'.$token)->assertOk()->assertSee('erika@example.com');
        expect(User::query()->where('email', 'erika@example.com')->exists())->toBeFalse();

        $this->post('/einladung/'.$token, ['company_name' => 'Muster Ferien'])->assertRedirect('/konto/passkeys?willkommen=1');

        $user = User::query()->where('email', 'erika@example.com')->sole();
        expect($user->role)->toBe(UserRole::CompanyAdmin)
            ->and($user->name)->toBe('Erika Mustermann')
            ->and($user->phone)->toBe('0171 123456')
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->company->name)->toBe('Muster Ferien')
            ->and($user->company->slug)->toBe('muster-ferien-2')
            ->and($user->company->users()->count())->toBe(1);
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();

        auth()->logout();
        $this->post('/einladung/'.$token, ['company_name' => 'Noch eine'])->assertStatus(410);
        $this->assertGuest();
        expect(Company::query()->where('name', 'Noch eine')->exists())->toBeFalse();
    });

    it('rejects expired, withdrawn and unknown links', function (Closure $change) {
        $token = openInvitation();
        $change(InvitationRequest::query()->sole());

        $this->get('/einladung/'.$token)->assertStatus(410)->assertSee('Dieser Link gilt nicht mehr');
        $this->post('/einladung/'.$token, ['company_name' => 'Muster'])->assertStatus(410);
        $this->assertGuest();
        expect(Company::query()->count())->toBe(0);
    })->with([
        'expired' => [fn (InvitationRequest $r) => $r->forceFill(['expires_at' => now()->subSecond()])->save()],
        'declined' => [fn (InvitationRequest $r) => $r->forceFill(['status' => InvitationStatus::Declined])->save()],
        'unknown' => [fn (InvitationRequest $r) => $r->delete()],
        'account exists' => [fn (InvitationRequest $r) => User::factory()->superAdmin()->create(['email' => $r->email])],
    ]);

    it('is valid for seven days', function () {
        $token = openInvitation();
        $this->travel(6)->days();
        $this->get('/einladung/'.$token)->assertOk();
        $this->travel(25)->hours();
        $this->get('/einladung/'.$token)->assertStatus(410);
    });

    it('needs a company name', function () {
        $token = openInvitation();
        $this->from('/einladung/'.$token)->post('/einladung/'.$token, ['company_name' => ' '])->assertSessionHasErrors('company_name');
        expect(InvitationRequest::query()->sole()->status)->toBe(InvitationStatus::Invited);
    });

    it('answers malformed tokens with 404 before any query', function (string $token) {
        $this->get('/einladung/'.$token)->assertNotFound();
    })->with([
        'short' => 'abc',
        'upper case' => str_repeat('A', 64),
        'injection' => rawurlencode("' OR '1'='1"),
        'union' => rawurlencode("1' UNION SELECT NULL--"),
        'drop' => rawurlencode("'; DROP TABLE users; --"),
    ]);
});

it('never creates an account from a login link', function () {
    $this->post('/anmelden/link', ['email' => 'niemand@example.com']);
    InvitationRequest::factory()->create(['email' => 'erika@example.com']);
    $this->post('/anmelden/link', ['email' => 'erika@example.com']);

    expect(User::query()->count())->toBe(1);
    Mail::assertNothingSent();
});

it('does not let guests register a passkey', function () {
    $this->getJson('/user/passkeys/options')->assertUnauthorized();
});

it('survives injection payloads in the form', function (string $payload) {
    askForInvitation(['email' => $payload])->assertSessionHasErrors('email');
    askForInvitation(['message' => $payload])->assertSessionHasNoErrors();
    expect(InvitationRequest::query()->sole()->message)->toBe($payload);
})->with(["' OR '1'='1", "' OR 1=1 --", "admin'--", "'; DROP TABLE users; --", '" OR ""="', "1' UNION SELECT NULL--"]);

describe('deletion', function () {
    it('removes finished requests after 30 days and keeps the rest', function () {
        InvitationRequest::factory()->create(['email' => 'offen@example.com']);
        InvitationRequest::factory()->declined()->create(['email' => 'abgelehnt@example.com']);
        InvitationRequest::factory()->invited(str_repeat('a', 64))->create(['email' => 'eingeladen@example.com']);
        InvitationRequest::factory()->create(['email' => 'angenommen@example.com'])
            ->forceFill(['status' => InvitationStatus::Accepted, 'accepted_at' => now()])->save();
        $emails = fn () => InvitationRequest::query()->orderBy('email')->pluck('email')->all();

        $this->travel(29)->days();
        app(InvitationService::class)->purge();
        expect($emails())->toHaveCount(4);

        $this->travel(1)->days();
        app(InvitationService::class)->purge();
        expect($emails())->toBe(['eingeladen@example.com', 'offen@example.com']);

        $this->travel(7)->days();
        app(InvitationService::class)->purge();
        expect($emails())->toBe(['offen@example.com']);
    });

    it('runs with any page view, once a day', function () {
        InvitationRequest::factory()->declined()->create(['decided_at' => now()->subDays(31)]);
        $this->get('/')->assertOk();
        expect(InvitationRequest::query()->count())->toBe(0)
            ->and(Cache::has('invitation-requests-purged'))->toBeTrue();
    });

    it('goes with the account', function () {
        $token = openInvitation();
        $this->post('/einladung/'.$token, ['company_name' => 'Muster']);
        $this->actingAs($this->admin);
        User::query()->where('email', 'erika@example.com')->sole()->delete();

        expect(InvitationRequest::query()->count())->toBe(0)
            ->and(ActivityLog::query()->get()->toJson())->not->toContain('erika@example.com');
    });
});

it('describes the form in the privacy policy unless it is closed', function () {
    app(LegalPages::class)->save([
        'operator' => 'Erika Mustermann Ferienwohnungen',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'kontakt@example.com',
        'log_retention_days' => 14,
    ]);

    $this->get('/datenschutz')->assertSee('Einladung anfragen')->assertSee('30 Tage, nachdem sie abgelehnt');
    $this->get('/einladung')->assertSee(route('legal.privacy'), false);

    setRegistrationMode(RegistrationMode::Closed);
    $this->app->forgetInstance(LegalPages::class);
    $this->get('/datenschutz')->assertDontSee('Einladung anfragen');
});
