<?php

use App\Enums\ShiftStatus;
use App\Filament\Resources\Shifts\Pages\CreateShift;
use App\Filament\Resources\Shifts\Pages\EditShift;
use App\Filament\Resources\Shifts\Pages\ListShifts;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->foreignAdmin = User::factory()->for($this->other)->companyAdmin()->create();
    $this->property = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
    $this->foreignProperty = Property::factory()->for($this->other)->create(['name' => 'Hafenblick']);
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create(['name' => 'Erika Mustermann']);
    $this->cleaner->properties()->attach($this->property);
    $this->colleague = User::factory()->for($this->company)->cleaner()->create(['name' => 'Max Mustermann']);
    $this->colleague->properties()->attach($this->property);
    $this->service = app(ShiftService::class);
});

function shiftData(array $overrides = []): array
{
    return [
        'date' => now('Europe/Berlin')->addDays(3)->format('Y-m-d'),
        'start_time' => '10:00',
        'end_time' => '14:00',
        'cleaner_id' => null,
        'notes' => 'Gästewechsel',
        ...$overrides,
    ];
}

describe('planning shifts', function () {
    it('creates an open shift in local time and stores UTC', function () {
        $shift = $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            'date' => '2027-07-10',
        ]));

        expect($shift->status)->toBe(ShiftStatus::Open)
            ->and($shift->company_id)->toBe($this->company->id)
            ->and($shift->cleaner_id)->toBeNull()
            // Summer time: 10:00 in Berlin is 08:00 UTC.
            ->and($shift->starts_at->utc()->format('Y-m-d H:i'))->toBe('2027-07-10 08:00')
            ->and($shift->timeLabel())->toBe('10:00–14:00');
    });

    it('assigns a cleaner right away', function () {
        $shift = $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            'cleaner_id' => $this->cleaner->id,
        ]));

        expect($shift->status)->toBe(ShiftStatus::Assigned)
            ->and($shift->cleaner_id)->toBe($this->cleaner->id);
    });

    it('accepts a cleaner assigned to all properties', function () {
        $all = User::factory()->for($this->company)->cleaner()->create(['assigned_to_all_properties' => true]);

        $shift = $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            'cleaner_id' => $all->id,
        ]));

        expect($shift->cleaner_id)->toBe($all->id);
    });

    it('rejects cleaners who do not work in the property', function (string $who) {
        $cleaner = match ($who) {
            'unassigned' => User::factory()->for($this->company)->cleaner()->create(),
            'inactive' => tap(User::factory()->for($this->company)->cleaner()->inactive()->create(), fn ($u) => $u->properties()->attach($this->property)),
            'foreign' => User::factory()->for($this->other)->cleaner()->create(['assigned_to_all_properties' => true]),
            'admin' => $this->companyAdmin,
        };

        expect(fn () => $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            'cleaner_id' => $cleaner->id,
        ])))->toThrow(ValidationException::class);
    })->with(['unassigned', 'inactive', 'foreign', 'admin']);

    it('rejects an end before the start', function () {
        expect(fn () => $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            'start_time' => '14:00',
            'end_time' => '10:00',
        ])))->toThrow(ValidationException::class);
    });

    it('rejects malformed input', function (array $overrides) {
        expect(fn () => $this->service->create($this->companyAdmin, shiftData([
            'property_id' => $this->property->id,
            ...$overrides,
        ])))->toThrow(ValidationException::class);
    })->with([
        'date' => [['date' => "2027-01-01' OR '1'='1"]],
        'time' => [['start_time' => '25:00']],
        'property' => [['property_id' => '1 OR 1=1']],
        'notes too long' => [['notes' => str_repeat('a', 2001)]],
    ]);

    it('rejects inactive properties for new shifts', function () {
        $this->property->update(['is_active' => false]);

        expect(fn () => $this->service->create($this->companyAdmin, shiftData(['property_id' => $this->property->id])))
            ->toThrow(ValidationException::class);
    });

    it('does not let company admins plan shifts for another company', function () {
        expect(fn () => $this->service->create($this->companyAdmin, shiftData(['property_id' => $this->foreignProperty->id])))
            ->toThrow(ValidationException::class);
        expect(Shift::query()->count())->toBe(0);
    });

    it('lets super admins plan shifts for any company', function () {
        $shift = $this->service->create($this->superAdmin, shiftData(['property_id' => $this->foreignProperty->id]));

        expect($shift->company_id)->toBe($this->other->id);
    });

    it('does not let cleaners plan shifts', function () {
        expect(fn () => $this->service->create($this->cleaner, shiftData(['property_id' => $this->property->id])))
            ->toThrow(AuthorizationException::class);
    });

    it('changes the time and opens the shift again when the cleaner is removed', function () {
        $shift = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();

        $this->service->update($this->companyAdmin, $shift, shiftData([
            'property_id' => $this->property->id,
            'start_time' => '11:00',
            'end_time' => '15:30',
            'cleaner_id' => null,
        ]));

        expect($shift->fresh()->status)->toBe(ShiftStatus::Open)
            ->and($shift->fresh()->cleaner_id)->toBeNull()
            ->and($shift->fresh()->timeLabel())->toBe('11:00–15:30');
    });

    it('does not let foreign admins change a shift', function () {
        $shift = Shift::factory()->forProperty($this->property)->create();

        expect(fn () => $this->service->update($this->foreignAdmin, $shift, shiftData(['property_id' => $this->foreignProperty->id])))
            ->toThrow(AuthorizationException::class);
        expect(fn () => $this->service->cancel($this->foreignAdmin, $shift))
            ->toThrow(AuthorizationException::class);
    });

    it('cancels a shift and brings it back', function () {
        $shift = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();

        $this->service->cancel($this->companyAdmin, $shift, 'Gast nicht angereist');
        expect($shift->fresh())
            ->status->toBe(ShiftStatus::Cancelled)
            ->cancellation_reason->toBe('Gast nicht angereist')
            ->cleaner_id->toBe($this->cleaner->id);

        expect(fn () => $this->service->update($this->companyAdmin, $shift, shiftData(['property_id' => $this->property->id])))
            ->toThrow(ValidationException::class);

        $this->service->reopen($this->companyAdmin, $shift);
        expect($shift->fresh())
            ->status->toBe(ShiftStatus::Assigned)
            ->cancelled_at->toBeNull();
    });

    it('opens upcoming shifts again when their cleaner is deleted', function () {
        $upcoming = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();
        $past = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->past()->create();

        $this->cleaner->delete();

        expect($upcoming->fresh())->status->toBe(ShiftStatus::Open)->cleaner_id->toBeNull()
            ->and($past->fresh())->status->toBe(ShiftStatus::Assigned)->cleaner_id->toBeNull();
    });

    it('writes changes to the activity log', function () {
        $this->actingAs($this->companyAdmin);
        $shift = $this->service->create($this->companyAdmin, shiftData(['property_id' => $this->property->id]));
        $this->service->cancel($this->companyAdmin, $shift, 'Storno');

        $events = ActivityLog::query()->where('subject_type', $shift->getMorphClass())->where('subject_id', $shift->id)->orderBy('id')->pluck('event');
        expect($events->all())->toBe(['created', 'updated']);
    });
});

describe('admin area', function () {
    it('shows company admins only their own shifts', function () {
        $own = Shift::factory()->forProperty($this->property)->create();
        $foreign = Shift::factory()->forProperty($this->foreignProperty)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListShifts::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign]);
    });

    it('hides past shifts by default', function () {
        $upcoming = Shift::factory()->forProperty($this->property)->create();
        $past = Shift::factory()->forProperty($this->property)->past()->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListShifts::class)
            ->assertCanSeeTableRecords([$upcoming])
            ->assertCanNotSeeTableRecords([$past]);
    });

    it('creates a shift through the form', function () {
        $this->actingAs($this->companyAdmin);

        Livewire::test(CreateShift::class)
            ->fillForm([
                'property_id' => $this->property->id,
                'date' => '2027-03-06',
                'start_time' => '10:00',
                'end_time' => '14:00',
                'cleaner_id' => $this->cleaner->id,
                'notes' => 'Gästewechsel',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $shift = Shift::query()->sole();
        expect($shift->cleaner_id)->toBe($this->cleaner->id)
            ->and($shift->localStart()->format('Y-m-d H:i'))->toBe('2027-03-06 10:00');
    });

    it('shows service errors on the form field', function () {
        $this->actingAs($this->companyAdmin);
        $stranger = User::factory()->for($this->company)->cleaner()->create();

        Livewire::test(CreateShift::class)
            ->fillForm([
                'property_id' => $this->property->id,
                'date' => '2027-03-06',
                'start_time' => '10:00',
                'end_time' => '14:00',
            ])
            ->set('data.cleaner_id', $stranger->id)
            ->call('create')
            ->assertHasFormErrors(['cleaner_id']);

        expect(Shift::query()->count())->toBe(0);
    });

    it('fills the edit form in local time', function () {
        $shift = Shift::factory()->forProperty($this->property)->create([
            'starts_at' => Carbon::parse('2027-01-15 09:00', 'Europe/Berlin')->utc(),
            'ends_at' => Carbon::parse('2027-01-15 12:30', 'Europe/Berlin')->utc(),
        ]);
        $this->actingAs($this->companyAdmin);

        Livewire::test(EditShift::class, ['record' => $shift->getRouteKey()])
            ->assertSchemaStateSet([
                'date' => '2027-01-15',
                'start_time' => '09:00',
                'end_time' => '12:30',
            ]);
    });

    it('cancels a shift from the list', function () {
        $shift = Shift::factory()->forProperty($this->property)->create();
        $this->actingAs($this->companyAdmin);

        Livewire::test(ListShifts::class)
            ->callTableAction('cancel', $shift, data: ['reason' => 'Buchung storniert'])
            ->assertHasNoTableActionErrors();

        expect($shift->fresh()->status)->toBe(ShiftStatus::Cancelled);
    });

    it('paints taken shifts in the brand lime like the app', function () {
        Shift::factory()->forProperty($this->property)->create()
            ->forceFill(['status' => ShiftStatus::Assigned, 'cleaner_id' => $this->cleaner->id])->save();

        expect(ShiftStatus::Assigned->getColor())->toBe('success');

        $this->actingAs($this->companyAdmin)->get('/admin/schichten')
            ->assertOk()
            ->assertSee('.fi-badge.fi-color-success', false)
            ->assertSee('fi-color-success', false);
    });

    it('keeps foreign shifts and cleaners out of the admin area', function () {
        $foreign = Shift::factory()->forProperty($this->foreignProperty)->create();

        $this->actingAs($this->companyAdmin)->get("/admin/schichten/{$foreign->id}/bearbeiten")->assertNotFound();
        $this->actingAs($this->cleaner)->get('/admin/schichten')->assertForbidden();
    });
});

describe('claiming shifts on the phone', function () {
    it('shows open shifts of the own properties only', function () {
        $other = Property::factory()->for($this->company)->create(['name' => 'Dünenhaus']);
        Shift::factory()->forProperty($this->property)->create();
        Shift::factory()->forProperty($other)->create();
        Shift::factory()->forProperty($this->foreignProperty)->create();

        $this->actingAs($this->cleaner)->get('/app')
            ->assertOk()
            ->assertSee('Seeblick')
            ->assertSee('Schicht übernehmen')
            ->assertDontSee('Dünenhaus')
            ->assertDontSee('Hafenblick');
    });

    it('hides past, cancelled and taken shifts from the open list', function () {
        Shift::factory()->forProperty($this->property)->past()->create(['notes' => 'vorbei']);
        Shift::factory()->forProperty($this->property)->cancelled()->create(['notes' => 'storniert']);
        Shift::factory()->forProperty($this->property)->assignedTo($this->colleague)->create(['notes' => 'vergeben']);

        $this->actingAs($this->cleaner)->get('/app')
            ->assertOk()
            ->assertDontSee('vorbei')
            ->assertDontSee('storniert')
            ->assertDontSee('vergeben')
            ->assertSee('Keine offenen Schichten');
    });

    it('lets a cleaner claim an open shift', function () {
        $shift = Shift::factory()->forProperty($this->property)->create();

        $this->actingAs($this->cleaner)
            ->post("/app/schichten/{$shift->id}/uebernehmen")
            ->assertRedirect(route('app.home'))
            ->assertSessionHas('status');

        expect($shift->fresh())
            ->status->toBe(ShiftStatus::Assigned)
            ->cleaner_id->toBe($this->cleaner->id)
            ->claimed_at->not->toBeNull();
        expect(ActivityLog::query()->where('event', 'claimed')->where('subject_id', $shift->id)->exists())->toBeTrue();

        $this->actingAs($this->cleaner)->get('/app')
            ->assertSee('Übernommen')
            ->assertSee('badge-assigned', false)
            ->assertSee('notice-success', false)
            ->assertDontSee('Schicht übernehmen');
    });

    it('gives a shift to the first cleaner only', function () {
        $shift = Shift::factory()->forProperty($this->property)->create();

        expect($this->service->claim($this->cleaner, $shift))->toBeTrue()
            ->and($this->service->claim($this->colleague, $shift))->toBeFalse()
            ->and($shift->fresh()->cleaner_id)->toBe($this->cleaner->id);

        $this->actingAs($this->colleague)
            ->post("/app/schichten/{$shift->id}/uebernehmen")
            ->assertRedirect(route('app.home'))
            ->assertSessionHas('notice');
    });

    it('does not let cleaners claim cancelled or past shifts', function () {
        $cancelled = Shift::factory()->forProperty($this->property)->cancelled()->create();
        $past = Shift::factory()->forProperty($this->property)->past()->create();

        expect($this->service->claim($this->cleaner, $cancelled))->toBeFalse()
            ->and($this->service->claim($this->cleaner, $past))->toBeFalse();
    });

    it('returns 404 for shifts the cleaner may not take', function (string $case) {
        $shift = match ($case) {
            'other property' => Shift::factory()->forProperty(Property::factory()->for($this->company)->create())->create(),
            'other company' => Shift::factory()->forProperty($this->foreignProperty)->create(),
            'inactive property' => Shift::factory()->forProperty(tap(Property::factory()->for($this->company)->create(['is_active' => false]), fn ($p) => $this->cleaner->properties()->attach($p)))->create(),
        };

        $this->actingAs($this->cleaner)->post("/app/schichten/{$shift->id}/uebernehmen")->assertNotFound();
        expect($shift->fresh()->cleaner_id)->toBeNull();
    })->with(['other property', 'other company', 'inactive property']);

    it('does not let admins or guests claim shifts', function () {
        $shift = Shift::factory()->forProperty($this->property)->create();

        $this->actingAs($this->companyAdmin)->post("/app/schichten/{$shift->id}/uebernehmen")->assertNotFound();
        auth()->logout();
        $this->post("/app/schichten/{$shift->id}/uebernehmen")->assertRedirect(route('login'));

        expect($shift->fresh()->cleaner_id)->toBeNull();
    });

    it('answers 404 for malformed shift ids', function (string $id) {
        $this->actingAs($this->cleaner)->post('/app/schichten/'.rawurlencode($id).'/uebernehmen')->assertNotFound();
    })->with(["1' OR '1'='1", '1 OR 1=1', '99999']);

    it('shows the cleaner their cancelled shift with the reason', function () {
        $shift = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();
        $this->service->cancel($this->companyAdmin, $shift, 'Gast nicht angereist');

        $this->actingAs($this->cleaner)->get('/app')
            ->assertSee('Abgesagt')
            ->assertSee('Gast nicht angereist');
    });

    it('links the address to the maps app of the device', function (string $userAgent, string $href) {
        $this->property->update(['street' => 'Musterstraße 1 & 2', 'postal_code' => '12345', 'city' => 'Musterstadt']);
        Shift::factory()->forProperty($this->property)->create();

        $this->actingAs($this->cleaner)->withHeader('User-Agent', $userAgent)->get('/app')
            ->assertOk()
            ->assertSee('Musterstraße 1 & 2, 12345 Musterstadt')
            ->assertSee('href="'.e($href.'Musterstra%C3%9Fe%201%20%26%202%2C%2012345%20Musterstadt').'"', false);
    })->with([
        'iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X)', 'https://maps.apple.com/?q='],
        'Android' => ['Mozilla/5.0 (Linux; Android 16; Pixel 10)', 'geo:0,0?q='],
        'other' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64)', 'https://www.google.com/maps/search/?api=1&query='],
    ]);

    it('leaves the address out when the property has none', function () {
        $this->property->update(['street' => null, 'postal_code' => null, 'city' => null]);
        Shift::factory()->forProperty($this->property)->create();

        $this->actingAs($this->cleaner)->get('/app')->assertOk()->assertDontSee('In Karten öffnen');
    });

    it('rate-limits claiming', function () {
        $shift = Shift::factory()->forProperty($this->property)->assignedTo($this->colleague)->create();
        $this->actingAs($this->cleaner);

        foreach (range(1, 20) as $i) {
            $this->post("/app/schichten/{$shift->id}/uebernehmen");
        }

        $this->post("/app/schichten/{$shift->id}/uebernehmen")->assertTooManyRequests();
    });
});

it('labels days the way people talk', function () {
    Carbon::setTestNow(Carbon::parse('2027-03-01 08:00', 'Europe/Berlin')); // a Monday

    $at = fn (string $start) => Shift::factory()->make([
        'starts_at' => Carbon::parse($start, 'Europe/Berlin'),
        'ends_at' => Carbon::parse($start, 'Europe/Berlin')->addHours(3),
    ]);

    expect($at('2027-03-01 10:00')->dayLabel())->toBe('Heute')
        ->and($at('2027-03-02 10:00')->dayLabel())->toBe('Morgen')
        ->and($at('2027-03-06 10:00')->dayLabel())->toBe('Samstag')
        ->and($at('2027-03-20 10:00')->dayLabel())->toBe('Sa., 20.03.2027');

    Carbon::setTestNow();
});

it('highlights today in the date picker', function () {
    $this->actingAs($this->companyAdmin)->get('/admin/schichten/neu')
        ->assertOk()
        ->assertSee('fi-fo-date-time-picker-calendar-day-today {', false);
});
