<?php

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\InvitationRequests\Pages\ListInvitationRequests;
use App\Filament\Resources\MailSettings\Pages\ListMailSettings;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Shifts\Pages\ListShifts;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Tables\MobileSummary;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->for($this->company)->companyAdmin()->create();
});

it('joins only non-empty summary parts', function () {
    expect(MobileSummary::join(['Seeblick', null, '', 'Ratzeburg']))->toBe('Seeblick · Ratzeburg')
        ->and(MobileSummary::join([null, '']))->toBeNull();
});

it('renders every admin list with a mobile summary column', function (string $page) {
    $property = Property::factory()->for($this->company)->create(['name' => 'Seeblick', 'city' => 'Musterstadt']);
    Shift::factory()->forProperty($property)->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(3)]);
    $this->actingAs($this->superAdmin);

    Livewire::test($page)
        ->assertOk()
        ->assertTableColumnExists('mobile_summary');
})->with([
    ListProperties::class,
    ListShifts::class,
    ListUsers::class,
    ListCompanies::class,
    ListMailSettings::class,
    ListActivityLogs::class,
    ListInvitationRequests::class,
]);

it('shows the key facts of a property in the mobile summary', function () {
    $property = Property::factory()->for($this->company)->create(['name' => 'Seeblick', 'city' => 'Musterstadt']);
    $this->actingAs($this->companyAdmin);

    Livewire::test(ListProperties::class)
        ->assertTableColumnStateSet('mobile_summary', 'Seeblick', $property)
        ->assertSee('Musterstadt · 0 Reinigungskräfte · 0 Checks');
});

describe('cleaner count of properties', function () {
    it('counts individually assigned cleaners and those assigned to all properties', function () {
        $property = Property::factory()->for($this->company)->create();
        $individual = User::factory()->for($this->company)->cleaner()->create();
        $individual->properties()->attach($property);
        User::factory()->for($this->company)->cleaner()->create()->forceFill(['assigned_to_all_properties' => true])->save();

        expect(Property::addCleanersCount(Property::query())->find($property->id)->cleaners_count)->toBe(2);
    });

    it('ignores inactive cleaners, admins and cleaners of other companies', function () {
        $property = Property::factory()->for($this->company)->create();
        User::factory()->for($this->company)->cleaner()->create()->forceFill(['assigned_to_all_properties' => true, 'is_active' => false])->save();
        User::factory()->for(Company::factory())->cleaner()->create()->forceFill(['assigned_to_all_properties' => true])->save();
        $this->companyAdmin->forceFill(['assigned_to_all_properties' => true])->save();

        expect(Property::addCleanersCount(Property::query())->find($property->id)->cleaners_count)->toBe(0);
    });

    it('shows the count in the property list', function () {
        $property = Property::factory()->for($this->company)->create();
        User::factory()->for($this->company)->cleaner()->create()->forceFill(['assigned_to_all_properties' => true])->save();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListProperties::class)
            ->assertTableColumnStateSet('cleaners_count', 1, $property);
    });
});

it('shows the number of checklist items per property', function () {
    $property = Property::factory()->for($this->company)->create();
    ChecklistItem::factory()->forProperty($property)->count(3)->create();
    $this->actingAs($this->companyAdmin);

    Livewire::test(ListProperties::class)
        ->assertTableColumnStateSet('checklist_items_count', 3, $property)
        ->assertSee('3 Checks');
});
