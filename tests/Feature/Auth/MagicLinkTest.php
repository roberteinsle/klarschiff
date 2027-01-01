<?php

use App\Enums\UserRole;
use App\Mail\MagicLinkMail;
use App\Models\Company;
use App\Models\MagicLoginToken;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('magic-link-request');
    config(['app.url' => 'https://klarschiff.example.com']);
});

function requestLink(string $email): TestResponse
{
    return test()->post('/anmelden/link', ['email' => $email]);
}

function sentToken(): string
{
    $url = null;
    Mail::assertSent(MagicLinkMail::class, function (MagicLinkMail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });

    return substr((string) $url, -64);
}

it('shows the login page with passkey first', function () {
    $this->get('/anmelden')
        ->assertOk()
        ->assertSeeInOrder(['Mit Passkey anmelden', 'Link per E-Mail senden']);
});

it('sends a login link to a known address and stores only the hash', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);

    requestLink('  Erika@Example.COM ')->assertRedirect('/anmelden')->assertSessionHas('status');

    $token = sentToken();
    expect($token)->toMatch('/^[0-9a-f]{64}$/');

    $record = MagicLoginToken::query()->where('user_id', $user->id)->sole();
    expect($record->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);
    expect($record->expires_at->diffInMinutes(now(), true))->toBeLessThanOrEqual(15);
});

it('builds the link from APP_URL, never from the request host', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    $this->withHeader('Host', 'evil.example')->post('/anmelden/link', ['email' => 'erika@example.com']);

    Mail::assertSent(MagicLinkMail::class, fn (MagicLinkMail $mail) => str_starts_with($mail->url, 'https://klarschiff.example.com/anmelden/link/'));
});

it('answers the same for known and unknown addresses', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    $known = requestLink('erika@example.com');
    $unknown = requestLink('niemand@example.com');

    expect($known->status())->toBe($unknown->status());
    expect($known->getSession()->get('status'))->toBe($unknown->getSession()->get('status'));
    Mail::assertSentCount(1);
});

it('sends nothing to inactive users or users of inactive companies', function () {
    User::factory()->inactive()->create(['email' => 'inaktiv@example.com']);
    User::factory()->for(Company::factory()->inactive())->create(['email' => 'firma@example.com']);

    requestLink('inaktiv@example.com');
    requestLink('firma@example.com');

    Mail::assertNothingSent();
});

it('creates the first platform admin from ADMIN_EMAIL', function () {
    config(['klarschiff.admin_email' => 'Chef@Example.com']);

    requestLink('chef@example.com');

    $admin = User::query()->where('email', 'chef@example.com')->sole();
    expect($admin->role)->toBe(UserRole::SuperAdmin)->and($admin->company_id)->toBeNull();
    Mail::assertSentCount(1);
});

it('invalidates older open links on a new request', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);

    requestLink('erika@example.com');
    requestLink('erika@example.com');

    expect(MagicLoginToken::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('only shows a confirm button on GET and logs in on POST', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();

    $this->get("/anmelden/link/{$token}")->assertOk()->assertSee('Jetzt anmelden');
    $this->assertGuest();

    $this->post("/anmelden/link/{$token}")->assertRedirect(route('passkeys.index', ['willkommen' => 1]));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('regenerates the session id on login', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();

    $this->get('/anmelden');
    $before = session()->getId();
    $this->post("/anmelden/link/{$token}");

    expect(session()->getId())->not->toBe($before);
});

it('cannot use a link twice', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();

    $this->post("/anmelden/link/{$token}");
    $this->post('/abmelden');

    $this->post("/anmelden/link/{$token}")->assertRedirect('/anmelden')->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('rejects expired links', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();

    $this->travel(16)->minutes();

    $this->post("/anmelden/link/{$token}")->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('rejects manipulated tokens', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();
    $manipulated = substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a');

    $this->post("/anmelden/link/{$manipulated}")->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('returns 404 for malformed tokens before any query', function (string $token) {
    $this->get('/anmelden/link/'.$token)->assertNotFound();
    $this->post('/anmelden/link/'.$token)->assertNotFound();
})->with([
    'too short' => [str_repeat('a', 63)],
    'too long' => [str_repeat('a', 65)],
    'upper case' => [str_repeat('A', 64)],
    'non hex' => [str_repeat('g', 64)],
    'sql' => [rawurlencode("' OR '1'='1")],
    'sql comment' => [rawurlencode("' OR 1=1 --")],
    'union' => [rawurlencode("1' UNION SELECT NULL--")],
]);

it('deletes all other links after a successful login', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    requestLink('erika@example.com');
    $token = sentToken();
    // A stale, unused token from another device
    $stale = new MagicLoginToken;
    $stale->forceFill(['user_id' => $user->id, 'token_hash' => hash('sha256', 'x'), 'expires_at' => now()->addMinutes(5)])->save();

    $this->post("/anmelden/link/{$token}");

    expect(MagicLoginToken::query()->where('user_id', $user->id)->pluck('token_hash')->all())
        ->toBe([hash('sha256', $token)]);
});

it('withstands SQL injection in the e-mail field', function (string $payload) {
    $admin = User::factory()->superAdmin()->create(['email' => 'admin@example.com']);

    $response = $this->post('/anmelden/link', ['email' => $payload]);

    expect($response->status())->toBeLessThan(500);
    $content = strtolower((string) $response->getContent());
    expect($content)->not->toContain('sqlstate')->not->toContain('syntax error');
    $this->assertGuest();
    Mail::assertNothingSent();
    expect($admin->fresh())->not->toBeNull();
})->with([
    "' OR '1'='1",
    "' OR 1=1 --",
    "admin'--",
    "'; DROP TABLE users; --",
    '" OR ""="',
    "1' UNION SELECT NULL--",
    'admin%27--',
    '%27%20OR%20%271%27%3D%271',
    "admin@example.com' OR '1'='1",
]);

it('rate limits link requests per address', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    foreach (range(1, 3) as $i) {
        requestLink('erika@example.com')->assertRedirect();
    }

    requestLink('erika@example.com')->assertStatus(429);
});

it('limits link requests per address and day, also from changing IPs', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    User::factory()->create(['email' => 'max@example.com']);
    $request = fn (string $email, int $i) => $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.{$i}"])
        ->post('/anmelden/link', ['email' => $email]);

    foreach (range(1, 20) as $i) {
        $request('erika@example.com', $i)->assertRedirect();

        // Requests rejected by the 10 minute limit do not count towards the day.
        if ($i % 3 === 0) {
            $request('erika@example.com', $i)->assertStatus(429);
            $this->travel(11)->minutes();
        }
    }

    $this->travel(11)->minutes();
    $request('Erika@example.com ', 21)->assertStatus(429);
    $request('max@example.com', 21)->assertRedirect();
    Mail::assertSentCount(21);

    $this->travel(1)->days();
    $request('erika@example.com', 22)->assertRedirect();
});

it('limits link requests for unknown addresses the same way', function () {
    foreach (range(1, 20) as $i) {
        requestLink('unbekannt@example.com')->assertRedirect();
        $this->travel(11)->minutes();
    }

    requestLink('unbekannt@example.com')->assertStatus(429);
    Mail::assertNothingSent();
});

it('rate limits redeeming links', function () {
    foreach (range(1, 10) as $i) {
        $this->post('/anmelden/link/'.str_repeat('a', 64));
    }

    $this->post('/anmelden/link/'.str_repeat('a', 64))->assertStatus(429);
});

it('validates the e-mail address', function (mixed $email) {
    $this->post('/anmelden/link', ['email' => $email])->assertSessionHasErrors('email');
})->with([
    'empty' => [''],
    'no address' => ['keine-adresse'],
    'too long' => [str_repeat('a', 250).'@example.com'],
]);

it('only accepts internal redirect targets', function (string $next, ?string $expected) {
    $this->get('/anmelden?next='.urlencode($next));

    expect(session('url.intended'))->toBe($expected === null ? null : url($expected));
})->with([
    'internal' => ['/admin/benutzer', '/admin/benutzer'],
    'protocol relative' => ['//evil.example', null],
    'absolute' => ['https://evil.example', null],
    'backslash' => ['/\\evil.example', null],
]);

it('keeps login tokens out of the referer', function () {
    $this->get('/anmelden')->assertHeader('Referrer-Policy', 'no-referrer');
});

it('logs out', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/abmelden')->assertRedirect('/anmelden');
    $this->assertGuest();
});

it('shows a wrong address right at the field and keeps what was typed', function () {
    $this->followingRedirects()
        ->from('/anmelden')
        ->post('/anmelden/link', ['email' => 'erika.example.com'])
        ->assertOk()
        ->assertSeeInOrder(['Mit Passkey anmelden', 'value="erika.example.com"', 'aria-describedby="email-error"', 'id="email-error"', 'Das ist keine vollständige E-Mail-Adresse.', 'Link per E-Mail senden'], false);
});

it('shows an invalid link at the top, not at the address field', function () {
    $this->followingRedirects()
        ->post('/anmelden/link/'.str_repeat('a', 64))
        ->assertOk()
        ->assertSeeInOrder(['Der Link ist ungültig oder abgelaufen.', 'Mit Passkey anmelden'])
        ->assertDontSee('id="email-error"', false);
});
