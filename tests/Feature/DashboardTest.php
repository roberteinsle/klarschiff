<?php

use App\Filament\Resources\Shifts\Pages\ListShifts;
use App\Filament\Widgets\ShiftStatsOverview;
use App\Filament\Widgets\UpcomingShifts;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\ShiftChecklistItem;
use App\Models\User;
use App\Services\ShiftStatistics;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    // Wednesday, 10:30 in Berlin.
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:30', 'Europe/Berlin'));

    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->property = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
    $this->foreignProperty = Property::factory()->for($this->other)->create(['name' => 'Hafenblick']);
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create(['name' => 'Erika Mustermann']);
    $this->cleaner->properties()->attach($this->property);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * @param  array<string, mixed>  $attributes
 */
function shiftAt(Property $property, string $start, int $hours = 4, array $attributes = []): Shift
{
    $startsAt = Carbon::parse($start, 'Europe/Berlin')->utc();

    return Shift::factory()->forProperty($property)->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHours($hours),
        ...$attributes,
    ]);
}

it('counts the key figures in local time', function () {
    // Today: one running, one completed, one later today; one cancelled.
    shiftAt($this->property, '2026-12-16 09:00')->forceFill(['cleaner_id' => $this->cleaner->id, 'status' => 'assigned'])->save();
    shiftAt($this->property, '2026-12-16 06:00', 3, ['completed_at' => now(), 'cleaner_id' => $this->cleaner->id, 'status' => 'assigned']);
    shiftAt($this->property, '2026-12-16 15:00');
    shiftAt($this->property, '2026-12-16 12:00', 4, ['status' => 'cancelled', 'cancelled_at' => now()]);
    // 00:30 Berlin on the next day is still 23:30 UTC today: it belongs to tomorrow.
    shiftAt($this->property, '2026-12-17 00:30');
    // Open in 4 days, not urgent.
    shiftAt($this->property, '2026-12-20 10:00');
    // Past, never completed.
    shiftAt($this->property, '2026-12-14 10:00', 4, ['cleaner_id' => $this->cleaner->id, 'status' => 'assigned']);
    // Completed last month.
    shiftAt($this->property, '2026-11-30 10:00', 4, ['completed_at' => Carbon::parse('2026-11-30 14:00', 'Europe/Berlin')]);
    // Another company: never counted for the company admin.
    shiftAt($this->foreignProperty, '2026-12-16 11:00');

    $stats = app(ShiftStatistics::class)->summary($this->companyAdmin);

    expect($stats)->toBe([
        'today' => 3,
        'today_running' => 1,
        'today_completed' => 1,
        'unassigned' => 3,
        'unassigned_urgent' => 2,
        'unfinished' => 1,
        'completed_this_month' => 1,
        'next_days' => 4,
    ]);

    expect(app(ShiftStatistics::class)->summary($this->superAdmin)['today'])->toBe(4);
});

it('shows nothing to cleaners', function () {
    shiftAt($this->property, '2026-12-16 15:00');

    expect(app(ShiftStatistics::class)->summary($this->cleaner))
        ->each->toBe(0);
});

it('shows the key figures on the dashboard', function () {
    shiftAt($this->property, '2026-12-16 15:00');

    $this->actingAs($this->companyAdmin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Schichten heute')
        ->assertSee('Unbesetzt')
        ->assertSee('Ohne Abschluss')
        ->assertSee('Erledigt im Dezember')
        ->assertSee('Nächste Schichten')
        ->assertDontSee('Willkommen');
});

it('lists upcoming shifts of the own company only', function () {
    $own = shiftAt($this->property, '2026-12-17 10:00');
    $foreign = shiftAt($this->foreignProperty, '2026-12-17 10:00');
    $cancelled = shiftAt($this->property, '2026-12-18 10:00', 4, ['status' => 'cancelled', 'cancelled_at' => now()]);
    $tooLate = shiftAt($this->property, '2026-12-28 10:00');
    $past = shiftAt($this->property, '2026-12-15 10:00');

    $this->actingAs($this->companyAdmin);

    Livewire::test(UpcomingShifts::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign, $cancelled, $tooLate, $past])
        ->assertSee('Morgen');
});

it('lists every company for super admins', function () {
    $own = shiftAt($this->property, '2026-12-17 10:00');
    $foreign = shiftAt($this->foreignProperty, '2026-12-17 10:00');

    $this->actingAs($this->superAdmin);

    Livewire::test(UpcomingShifts::class)->assertCanSeeTableRecords([$own, $foreign]);
});

it('hides the shift widgets from cleaners', function () {
    $this->actingAs($this->cleaner);

    expect(ShiftStatsOverview::canView())->toBeFalse()
        ->and(UpcomingShifts::canView())->toBeFalse();
});

it('filters the shift list for shifts that ended without completion', function () {
    $unfinished = shiftAt($this->property, '2026-12-14 10:00');
    $done = shiftAt($this->property, '2026-12-14 15:00', 2, ['completed_at' => now()]);
    $upcoming = shiftAt($this->property, '2026-12-18 10:00');

    $this->actingAs($this->companyAdmin);

    Livewire::test(ListShifts::class)
        ->set('tableFilters.upcoming.isActive', false)
        ->set('tableFilters.unfinished.isActive', true)
        ->assertCanSeeTableRecords([$unfinished])
        ->assertCanNotSeeTableRecords([$done, $upcoming]);
});

it('counts the current checklist of the property until the cleaner makes progress', function () {
    ChecklistItem::factory()->forProperty($this->property)->count(3)->create();
    $assigned = ['cleaner_id' => $this->cleaner->id, 'status' => 'assigned'];
    // Opened while the property had no checklist yet: no copied points.
    $openedEarly = shiftAt($this->property, '2026-12-17 10:00', 4, [...$assigned, 'checklist_started_at' => now()]);
    $notOpened = shiftAt($this->property, '2026-12-18 10:00', 4, $assigned);
    $inProgress = shiftAt($this->property, '2026-12-19 10:00', 4, [...$assigned, 'checklist_started_at' => now()]);
    foreach ([now(), null] as $position => $checkedAt) {
        (new ShiftChecklistItem)->forceFill([
            'shift_id' => $inProgress->id,
            'company_id' => $inProgress->company_id,
            'title' => 'Punkt '.$position,
            'position' => $position,
            'checked_at' => $checkedAt,
        ])->save();
    }
    $done = shiftAt($this->property, '2026-12-16 07:00', 2, [...$assigned, 'completed_at' => now()]);
    $empty = shiftAt(Property::factory()->for($this->company)->create(), '2026-12-17 12:00');

    $this->actingAs($this->companyAdmin);

    Livewire::test(UpcomingShifts::class)
        ->assertTableColumnStateSet('progress', '0 von 3', $openedEarly)
        ->assertTableColumnStateSet('progress', '0 von 3', $notOpened)
        ->assertTableColumnStateSet('progress', '1 von 2', $inProgress)
        ->assertTableColumnStateSet('progress', '–', $empty);

    Livewire::test(ListShifts::class)
        ->set('tableFilters.upcoming.isActive', false)
        ->assertTableColumnStateSet('checklist', '0 von 3', $openedEarly)
        ->assertTableColumnStateSet('checklist', 'Bereit', $done);
});
