<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use App\Services\Auth\ImpersonationService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->companyAdmin()->for($this->company)->create();
    $this->cleaner = User::factory()->cleaner()->for($this->company)->create();
});

it('lets a super admin act as a cleaner and switch back', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('impersonate')->table($this->cleaner))
        ->assertRedirect(route('app.home'));

    expect(auth()->id())->toBe($this->cleaner->id)
        ->and(session(ImpersonationService::SESSION_KEY))->toBe($this->superAdmin->id);

    $this->get(route('app.home'))->assertOk()->assertSee('Zurück zu meinem Konto');

    $this->post(route('impersonation.stop'))->assertRedirect(route('filament.admin.resources.benutzer.index'));

    expect(auth()->id())->toBe($this->superAdmin->id)
        ->and(session()->has(ImpersonationService::SESSION_KEY))->toBeFalse()
        ->and(ActivityLog::query()->pluck('event')->all())
        ->toContain('impersonation_started', 'impersonation_stopped');
});

it('shows the banner in the admin panel while acting as a company admin', function () {
    $this->actingAs($this->companyAdmin)
        ->withSession([ImpersonationService::SESSION_KEY => $this->superAdmin->id])
        ->get('/admin')
        ->assertOk()
        ->assertSee('Zurück zu meinem Konto');
});

it('never offers the action on super admins or inactive users', function () {
    $inactive = User::factory()->cleaner()->inactive()->for($this->company)->create();
    $otherSuper = User::factory()->superAdmin()->create();

    $this->actingAs($this->superAdmin);
    Livewire::test(ListUsers::class)
        ->assertActionVisible(TestAction::make('impersonate')->table($this->cleaner))
        ->assertActionHidden(TestAction::make('impersonate')->table($inactive))
        ->assertActionHidden(TestAction::make('impersonate')->table($otherSuper))
        ->assertActionHidden(TestAction::make('impersonate')->table($this->superAdmin));

});

it('lets a company admin act as a cleaner of the own company and switch back', function () {
    $this->actingAs($this->companyAdmin);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('impersonate')->table($this->cleaner))
        ->assertRedirect(route('app.home'));

    expect(auth()->id())->toBe($this->cleaner->id);

    $this->post(route('impersonation.stop'))->assertRedirect(route('filament.admin.resources.benutzer.index'));
    expect(auth()->id())->toBe($this->companyAdmin->id);
});

it('keeps company admins away from other admins and other companies', function () {
    $otherAdmin = User::factory()->companyAdmin()->for($this->company)->create();
    $foreignCleaner = User::factory()->cleaner()->for(Company::factory())->create();
    $service = app(ImpersonationService::class);

    expect($service->canImpersonate($this->companyAdmin, $otherAdmin))->toBeFalse()
        ->and($service->canImpersonate($this->companyAdmin, $foreignCleaner))->toBeFalse()
        ->and($service->canImpersonate($this->companyAdmin, $this->superAdmin))->toBeFalse()
        ->and($service->canImpersonate($this->cleaner, $this->companyAdmin))->toBeFalse();

    $this->actingAs($this->companyAdmin);
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('impersonate')->table($otherAdmin));

    expect(fn () => $service->start($this->companyAdmin, $foreignCleaner))
        ->toThrow(AuthorizationException::class);
});

it('blocks passkey changes while acting as someone else', function () {
    $this->actingAs($this->cleaner)
        ->withSession([ImpersonationService::SESSION_KEY => $this->superAdmin->id])
        ->getJson('/user/passkeys/options')
        ->assertForbidden();
});

it('logs out completely when the stored admin may no longer act as this user', function () {
    $this->companyAdmin->forceFill(['is_active' => false])->save();

    $this->actingAs($this->cleaner)
        ->withSession([ImpersonationService::SESSION_KEY => $this->companyAdmin->id])
        ->post(route('impersonation.stop'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('ignores the stop route without impersonation', function () {
    $this->actingAs($this->cleaner)->post(route('impersonation.stop'))->assertRedirect(route('start'));
    expect(auth()->id())->toBe($this->cleaner->id);
});
