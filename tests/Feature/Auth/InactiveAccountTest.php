<?php

use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\Auth\ImpersonationService;
use App\Services\UserAdminService;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $this->withoutVite();
    $this->company = Company::factory()->create();
    $this->admin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create(['assigned_to_all_properties' => true]);
    $this->shift = Shift::factory()->forProperty(Property::factory()->for($this->company)->create(['name' => 'Seeblick']))->create();
});

it('signs out a cleaner who was switched off', function () {
    $this->actingAs($this->cleaner)->get(route('app.home'))->assertOk()->assertSee('Seeblick');

    app(UserAdminService::class)->update($this->admin, $this->cleaner, ['is_active' => false]);

    $this->get(route('app.home'))->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'Dieses Konto ist deaktiviert.']);
    $this->assertGuest();
});

it('signs out everyone of a company that was switched off', function (string $user, string $path) {
    $this->company->update(['is_active' => false]);

    $this->actingAs($this->{$user}->fresh())->get($path)->assertRedirect(route('login'));
    $this->assertGuest();
})->with([
    'cleaner' => ['cleaner', '/app'],
    'admin' => ['admin', '/admin'],
]);

it('answers background requests with 401', function () {
    $this->cleaner->forceFill(['is_active' => false])->save();

    $this->actingAs($this->cleaner)->getJson(route('app.home'))->assertUnauthorized();
    $this->assertGuest();
});

it('makes old remember cookies useless, even after a reactivation', function () {
    $this->cleaner->setRememberToken('old-token');
    $this->cleaner->save();
    $cookie = [Auth::guard('web')->getRecallerName() => $this->cleaner->id.'|old-token|'.$this->cleaner->getAuthPassword()];

    app(UserAdminService::class)->update($this->admin, $this->cleaner, ['is_active' => false]);
    app(UserAdminService::class)->update($this->admin, $this->cleaner, ['is_active' => true]);

    $this->withCookies($cookie)->get(route('app.home'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('ends acting as someone else when the admin was switched off', function () {
    $this->admin->forceFill(['is_active' => false])->save();

    $this->actingAs($this->cleaner)
        ->withSession([ImpersonationService::SESSION_KEY => $this->admin->id])
        ->get(route('app.home'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

it('leaves active accounts and guests alone', function () {
    $this->get('/')->assertOk();
    $this->actingAs($this->cleaner)->get(route('app.home'))->assertOk();
    $this->actingAs($this->admin)->get('/admin')->assertOk();
});
