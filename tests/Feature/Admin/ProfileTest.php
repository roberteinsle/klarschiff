<?php

use App\Filament\Pages\EditProfile;
use App\Models\Company;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->user = User::factory()->companyAdmin()->for($this->company)->create(['email' => 'erika@example.com']);
});

it('stores a changed profile e-mail in lower case', function () {
    $this->actingAs($this->user);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'Erika.Neu@Example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->user->fresh()->email)->toBe('erika.neu@example.com');
});

it('rejects an e-mail of another account in different case', function () {
    User::factory()->cleaner()->for($this->company)->create(['email' => 'max@example.com']);
    $this->actingAs($this->user);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'MAX@example.com'])
        ->call('save')
        ->assertHasFormErrors(['email']);

    expect($this->user->fresh()->email)->toBe('erika@example.com');
});

it('keeps the own address when only its case changes', function () {
    $this->actingAs($this->user);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'Erika@Example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->user->fresh()->email)->toBe('erika@example.com');
});
