<?php

use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Shifts\Pages\EditShift;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use Filament\Support\View\Components\ModalComponent;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->admin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create(['name' => 'Erika Mustermann']);
    $this->property = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
    $this->actingAs($this->admin);
});

it('says what is lost with a property', function () {
    Shift::factory()->count(2)->forProperty($this->property)->create();
    ChecklistItem::factory()->forProperty($this->property)->create();

    Livewire::test(EditProperty::class, ['record' => $this->property->getRouteKey()])
        ->mountAction('delete')
        ->assertMountedActionModalSee('„Seeblick“ löschen?')
        ->assertMountedActionModalSee('Mit gelöscht: 2 Schichten samt Häkchen, Mängeln und Fotos und die Checkliste mit 1 Punkt.')
        ->assertMountedActionModalSee('schalte „Aktiv“ aus')
        ->assertMountedActionModalSee('Mietobjekt löschen');
});

it('does not list losses for an empty property and still deletes it', function () {
    Livewire::test(ListProperties::class)
        ->mountTableAction('delete', $this->property)
        ->assertMountedActionModalDontSee('Mit gelöscht')
        ->callMountedTableAction();

    expect(Property::query()->whereKey($this->property->id)->exists())->toBeFalse();
});

it('suggests cancelling instead of deleting a planned shift', function () {
    $shift = Shift::factory()->forProperty($this->property)->create();

    Livewire::test(EditShift::class, ['record' => $shift->getRouteKey()])
        ->mountAction('delete')
        ->assertMountedActionModalSee('Schicht löschen?')
        ->assertMountedActionModalSee('sag die Schicht besser ab');
});

it('says how many shifts become open again with a cleaner', function () {
    Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();

    Livewire::test(EditUser::class, ['record' => $this->cleaner->getRouteKey()])
        ->mountAction('delete')
        ->assertMountedActionModalSee('1 kommende Schicht ist danach wieder offen.')
        ->callMountedAction();

    expect(Shift::query()->sole()->cleaner_id)->toBeNull();
});

it('keeps dialogs open on a tap next to them', function () {
    expect(ModalComponent::$isClosedByClickingAway)->toBeFalse();
});
