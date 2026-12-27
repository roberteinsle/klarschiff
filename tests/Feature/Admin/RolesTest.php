<?php

use App\Enums\UserRole;
use App\Filament\Resources\MailSettings\Pages\ListMailSettings;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Company;
use App\Models\MailSetting;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\UserAdminService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create();
    $this->foreignCleaner = User::factory()->for($this->other)->cleaner()->create();
});

describe('panel access', function () {
    it('lets admins into /admin', function (string $who) {
        $this->actingAs($this->{$who})->get('/admin')->assertOk();
    })->with(['superAdmin', 'companyAdmin']);

    it('keeps cleaners out of /admin', function () {
        $this->actingAs($this->cleaner)->get('/admin')->assertForbidden();
        $this->actingAs($this->cleaner)->get('/admin/benutzer')->assertForbidden();
    });

    it('sends guests to the login page', function () {
        $this->get('/admin')->assertRedirect('/anmelden');
    });

    it('keeps inactive admins out', function () {
        $this->companyAdmin->forceFill(['is_active' => false])->save();
        $this->actingAs($this->companyAdmin)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('sends each role to its start page', function () {
        $this->actingAs($this->cleaner)->get('/start')->assertRedirect(route('app.home'));
        $this->actingAs($this->companyAdmin)->get('/start')->assertRedirect(url('/admin'));
    });

    it('shows cleaners only shifts of their properties', function () {
        $mine = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
        $other = Property::factory()->for($this->company)->create(['name' => 'Hafen']);
        $this->cleaner->properties()->attach($mine);
        Shift::factory()->forProperty($mine)->create();
        Shift::factory()->forProperty($other)->create();

        $this->actingAs($this->cleaner)->get('/app')->assertOk()->assertSee('Seeblick')->assertDontSee('Hafen');
    });
});

describe('company scoping', function () {
    it('shows company admins only their own users', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->cleaner, $this->companyAdmin])
            ->assertCanNotSeeTableRecords([$this->foreignCleaner, $this->superAdmin]);
    });

    it('shows company admins only their own properties', function () {
        $own = Property::factory()->for($this->company)->create();
        $foreign = Property::factory()->for($this->other)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListProperties::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign]);
    });

    it('blocks editing records of another company', function () {
        $foreign = Property::factory()->for($this->other)->create();
        $this->actingAs($this->companyAdmin);

        $this->get("/admin/mietobjekte/{$foreign->id}/bearbeiten")->assertNotFound();
        $this->get("/admin/benutzer/{$this->foreignCleaner->id}/bearbeiten")->assertNotFound();
        $this->get("/admin/firmen/{$this->other->id}/bearbeiten")->assertNotFound();
    });

    it('lets super admins see everything', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->cleaner, $this->foreignCleaner, $this->companyAdmin]);
    });

    it('keeps the global SMTP away from company admins', function () {
        $global = MailSetting::factory()->create();
        $own = MailSetting::factory()->create();
        $own->forceFill(['company_id' => $this->company->id])->save();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListMailSettings::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$global]);
        expect($this->companyAdmin->can('update', $global))->toBeFalse();
    });
});

describe('creating users', function () {
    it('lets company admins create cleaners in their own company only', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Lisa Beispiel',
                'email' => 'Lisa@Example.com',
                'phone' => '0123 456789',
                'role' => UserRole::Cleaner->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'lisa@example.com')->sole();
        expect($user->role)->toBe(UserRole::Cleaner)
            ->and($user->company_id)->toBe($this->company->id)
            ->and($user->phone)->toBe('0123 456789');
    });

    it('does not let company admins hand out admin roles', function (UserRole $role) {
        expect(fn () => app(UserAdminService::class)->create($this->companyAdmin, [
            'name' => 'Max Mustermann',
            'email' => 'max@example.com',
            'role' => $role->value,
        ]))->toThrow(ValidationException::class);
    })->with([UserRole::CompanyAdmin, UserRole::SuperAdmin]);

    it('ignores a foreign company id sent by a company admin', function () {
        $user = app(UserAdminService::class)->create($this->companyAdmin, [
            'name' => 'Max Mustermann',
            'email' => 'max@example.com',
            'role' => UserRole::Cleaner->value,
            'company_id' => $this->other->id,
        ]);

        expect($user->company_id)->toBe($this->company->id);
    });

    it('lets super admins create company admins', function () {
        $this->actingAs($this->superAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Erika Mustermann',
                'email' => 'erika@example.com',
                'role' => UserRole::CompanyAdmin->value,
                'company_id' => $this->other->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'erika@example.com')->sole();
        expect($user->role)->toBe(UserRole::CompanyAdmin)->and($user->company_id)->toBe($this->other->id);
    });

    it('lets a super admin create a cleaner with single properties', function () {
        $this->actingAs($this->superAdmin);
        $flat = Property::factory()->for($this->other)->create();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Max Mustermann',
                'email' => 'Max-Mustermann@Example.com',
                'role' => UserRole::Cleaner->value,
                'company_id' => $this->other->id,
                'is_active' => true,
                'assigned_to_all_properties' => false,
                'properties' => [$flat->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'max-mustermann@example.com')->sole();
        expect($user->company_id)->toBe($this->other->id)
            ->and($user->properties()->pluck('properties.id')->all())->toBe([$flat->id]);
    });

    it('rejects an existing e-mail address in different case without a server error', function () {
        $this->actingAs($this->superAdmin);
        User::factory()->cleaner()->for($this->other)->create(['email' => 'erika@example.com']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Erika Mustermann',
                'email' => 'Erika@Example.COM',
                'role' => UserRole::Cleaner->value,
                'company_id' => $this->other->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);

        expect(User::query()->where('email', 'erika@example.com')->count())->toBe(1);
    });

    it('rejects duplicate e-mail addresses', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Doppelt', 'email' => $this->cleaner->email, 'role' => UserRole::Cleaner->value])
            ->call('create')
            ->assertHasFormErrors(['email']);
    });

    it('validates required fields and lengths', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => '', 'email' => 'kaputt', 'phone' => str_repeat('1', 51), 'role' => UserRole::Cleaner->value])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'phone' => 'max']);
    });
});

describe('editing users', function () {
    it('does not let company admins edit other company admins', function () {
        $colleague = User::factory()->for($this->company)->companyAdmin()->create();

        expect($this->companyAdmin->can('update', $colleague))->toBeFalse();
        expect(fn () => app(UserAdminService::class)->update($this->companyAdmin, $colleague, ['name' => 'X']))
            ->toThrow(AuthorizationException::class);
    });

    it('prevents users from deactivating or demoting themselves', function () {
        app(UserAdminService::class)->update($this->superAdmin, $this->superAdmin, [
            'name' => 'Neu',
            'role' => UserRole::Cleaner->value,
            'is_active' => false,
        ]);

        $fresh = $this->superAdmin->fresh();
        expect($fresh->role)->toBe(UserRole::SuperAdmin)->and($fresh->is_active)->toBeTrue()->and($fresh->name)->toBe('Neu');
        expect($this->superAdmin->can('delete', $this->superAdmin))->toBeFalse();
    });

    it('assigns a cleaner to individual properties', function () {
        $a = Property::factory()->for($this->company)->create();
        $b = Property::factory()->for($this->company)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(EditUser::class, ['record' => $this->cleaner->getRouteKey()])
            ->fillForm(['properties' => [$a->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($this->cleaner->workableProperties()->pluck('id')->all())->toBe([$a->id]);
        expect($b->cleaners()->whereKey($this->cleaner->id)->exists())->toBeFalse();
    });

    it('rejects properties of another company', function () {
        $foreign = Property::factory()->for($this->other)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(EditUser::class, ['record' => $this->cleaner->getRouteKey()])
            ->fillForm(['properties' => [$foreign->id]])
            ->call('save')
            ->assertHasFormErrors(['properties.0']);

        expect($this->cleaner->properties()->count())->toBe(0);
    });

    it('assigns a cleaner to all properties, including future ones', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(EditUser::class, ['record' => $this->cleaner->getRouteKey()])
            ->fillForm(['assigned_to_all_properties' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $later = Property::factory()->for($this->company)->create();
        $foreign = Property::factory()->for($this->other)->create();

        expect($this->cleaner->fresh()->workableProperties()->pluck('id')->all())->toBe([$later->id]);
        expect($later->cleaners()->whereKey($this->cleaner->id)->exists())->toBeTrue();
        expect($foreign->cleaners()->whereKey($this->cleaner->id)->exists())->toBeFalse();
    });
});

describe('properties', function () {
    it('creates properties in the company of a company admin', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(CreateProperty::class)
            ->fillForm(['name' => 'Wohnung Seeblick', 'city' => 'Musterstadt'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Property::query()->where('name', 'Wohnung Seeblick')->sole()->company_id)->toBe($this->company->id);
    });

    it('assigns cleaners of the own company only', function () {
        $property = Property::factory()->for($this->company)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->fillForm(['assignedCleaners' => [$this->foreignCleaner->id]])
            ->call('save')
            ->assertHasFormErrors(['assignedCleaners.0']);

        Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
            ->fillForm(['assignedCleaners' => [$this->cleaner->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($property->assignedCleaners()->pluck('users.id')->all())->toBe([$this->cleaner->id]);
    });

    it('denies cleaners any changes', function () {
        $property = Property::factory()->for($this->company)->create();

        expect($this->cleaner->can('create', Property::class))->toBeFalse()
            ->and($this->cleaner->can('update', $property))->toBeFalse()
            ->and($this->cleaner->can('delete', $property))->toBeFalse();
    });
});

describe('avatars', function () {
    it('serves avatars only within the company', function () {
        Storage::fake('local');
        Storage::disk('local')->put('avatars/a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $this->cleaner->forceFill(['avatar_path' => 'avatars/a.png'])->save();

        $this->actingAs($this->companyAdmin)->get(route('avatar.show', $this->cleaner))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs(User::factory()->for($this->other)->companyAdmin()->create())->get(route('avatar.show', $this->cleaner))->assertForbidden();
        auth()->logout();
        $this->get(route('avatar.show', $this->cleaner))->assertRedirect('/anmelden');
    });
});
