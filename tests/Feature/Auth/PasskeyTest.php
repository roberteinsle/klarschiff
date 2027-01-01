<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

function passkeyFor(User $user): Passkey
{
    return (new Passkey)->setRelation('user', $user);
}

it('allows passkey login for active users', function () {
    expect(Passkeys::allowsLogin(new Request, passkeyFor(User::factory()->create())))->toBeTrue();
});

it('blocks passkey login for inactive users and inactive companies', function (Closure $makeUser) {
    expect(fn () => Passkeys::allowsLogin(new Request, passkeyFor($makeUser())))
        ->toThrow(ValidationException::class);
})->with([
    'inactive user' => [fn () => User::factory()->inactive()->create()],
    'inactive company' => [fn () => User::factory()->for(Company::factory()->inactive())->create()],
]);

it('serves passkey login options to guests', function () {
    $this->getJson('/passkeys/login/options')->assertOk()->assertJsonStructure(['options' => ['challenge']]);
});

it('rate limits the passkey login', function () {
    foreach (range(1, 6) as $i) {
        $this->getJson('/passkeys/login/options');
    }

    $this->getJson('/passkeys/login/options')->assertStatus(429);
});

it('shows the passkey page with a welcome hint after the first link login', function () {
    $this->actingAs(User::factory()->create())
        ->get('/konto/passkeys?willkommen=1')
        ->assertOk()
        ->assertSee('Beim nächsten Mal geht es schneller')
        ->assertSee('Passkey einrichten');
});

it('asks before a passkey is removed', function () {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->forceCreate([
        'name' => 'Mein Handy',
        'credential_id' => 'test-credential',
        'credential' => [],
    ]);
    $id = 'passkey-weg-'.$passkey->getKey();

    $this->actingAs($user)
        ->get('/konto/passkeys')
        ->assertOk()
        ->assertSee('data-confirm="'.$id.'"', false)
        ->assertSee('<dialog id="'.$id.'"', false)
        ->assertSee('Passkey entfernen?')
        ->assertSee('Mit „Mein Handy“ kannst du dich danach nicht mehr anmelden.');
});
