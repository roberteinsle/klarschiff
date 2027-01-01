<?php

use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\RelationManagers\ChecklistItemsRelationManager;
use App\Filament\Resources\Shifts\Pages\EditShift;
use App\Filament\Resources\Shifts\RelationManagers\ChecklistItemsRelationManager as ShiftChecklistRelationManager;
use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\ChecklistImporter;
use App\Services\ChecklistService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');

    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->companyAdmin = User::factory()->for($this->company)->companyAdmin()->create();
    $this->foreignAdmin = User::factory()->for($this->other)->companyAdmin()->create();
    $this->property = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
    $this->second = Property::factory()->for($this->company)->create(['name' => 'Dünenblick']);
    $this->foreignProperty = Property::factory()->for($this->other)->create(['name' => 'Hafenblick']);
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create(['name' => 'Erika Mustermann']);
    $this->cleaner->properties()->attach($this->property);
    $this->colleague = User::factory()->for($this->company)->cleaner()->create(['name' => 'Max Mustermann']);
    $this->colleague->properties()->attach($this->property);
    $this->service = app(ChecklistService::class);

    $this->shift = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();
});

function pngBytes(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
}

function itemData(array $overrides = []): array
{
    return ['section' => 'Küche', 'title' => 'Arbeitsflächen abwischen', 'hint' => null, 'requires_photo' => false, ...$overrides];
}

/** Completes n earlier cleanings of the property. */
function completeCleanings(Property $property, User $cleaner, int $count): void
{
    Shift::factory()->count($count)->forProperty($property)->assignedTo($cleaner)->create()
        ->each(fn (Shift $shift) => $shift->forceFill(['completed_at' => now()->subDay(), 'completed_by' => $cleaner->id])->save());
}

describe('template', function () {
    it('appends points in order and logs them', function () {
        $a = $this->service->create($this->companyAdmin, $this->property, itemData());
        $b = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'Spüle reinigen']));

        expect($a->position)->toBe(1)
            ->and($b->position)->toBe(2)
            ->and($a->company_id)->toBe($this->company->id)
            ->and(ActivityLog::query()->where('subject_type', $a->getMorphClass())->count())->toBe(2);
    });

    it('reorders points of the property only', function () {
        $a = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'A']));
        $b = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'B']));
        $foreign = ChecklistItem::factory()->forProperty($this->second)->create(['position' => 7]);

        $this->service->reorder($this->companyAdmin, $this->property, [$b->id, $a->id, $foreign->id]);

        expect($this->property->checklistItems()->pluck('title')->all())->toBe(['B', 'A'])
            ->and($foreign->fresh()->position)->toBe(7);
    });

    it('moves points one place up and down', function () {
        $a = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'A']));
        $b = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'B']));
        $c = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'C']));

        $this->service->move($this->companyAdmin, $c, -1);
        expect($this->property->checklistItems()->pluck('title')->all())->toBe(['A', 'C', 'B']);

        $this->service->move($this->companyAdmin, $a->fresh(), 1);
        expect($this->property->checklistItems()->pluck('title')->all())->toBe(['C', 'A', 'B'])
            ->and($this->property->checklistItems()->pluck('position')->all())->toBe([1, 2, 3]);

        // Edges stay put.
        $this->service->move($this->companyAdmin, $b->fresh(), 1);
        expect($this->property->checklistItems()->pluck('title')->all())->toBe(['C', 'A', 'B']);
    });

    it('keeps admins of other companies from moving points', function () {
        $a = $this->service->create($this->companyAdmin, $this->property, itemData());
        $this->service->move($this->foreignAdmin, $a, 1);
    })->throws(AuthorizationException::class);

    it('moves points with the arrow buttons in the admin', function () {
        $a = $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'A']));
        $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'B']));

        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->assertTableActionDisabled('up', $a)
            ->callTableAction('down', $a);

        expect($this->property->checklistItems()->pluck('title')->all())->toBe(['B', 'A']);
    });

    it('stores a guide time in minutes', function () {
        $item = $this->service->create($this->companyAdmin, $this->property, itemData(['target_minutes' => 15]));

        expect($item->target_minutes)->toBe(15);
    });

    it('rejects guide times over ten hours', function () {
        $this->service->create($this->companyAdmin, $this->property, itemData(['target_minutes' => 601]));
    })->throws(ValidationException::class);

    it('validates input', function () {
        $this->service->create($this->companyAdmin, $this->property, itemData(['title' => str_repeat('x', 501)]));
    })->throws(ValidationException::class);

    it('rejects reference photo paths outside the checklist folder', function () {
        $this->service->create($this->companyAdmin, $this->property, itemData(['reference_photo_path' => 'avatars/../x.png']));
    })->throws(ValidationException::class);

    it('keeps admins out of other companies', function () {
        $this->service->create($this->foreignAdmin, $this->property, itemData());
    })->throws(AuthorizationException::class);

    it('keeps cleaners out of the template', function () {
        $this->service->create($this->cleaner, $this->property, itemData());
    })->throws(AuthorizationException::class);

    it('copies a checklist with photos from another property', function () {
        Storage::disk('local')->put('checklists/reference/'.$this->second->id.'/a.png', pngBytes());
        ChecklistItem::factory()->forProperty($this->second)->create(['title' => 'Betten beziehen', 'reference_photo_path' => 'checklists/reference/'.$this->second->id.'/a.png', 'requires_photo' => true]);
        $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'Alt']));

        $count = $this->service->copyFrom($this->companyAdmin, $this->property, $this->second, replace: true);

        $copy = $this->property->checklistItems()->sole();
        expect($count)->toBe(1)
            ->and($copy->title)->toBe('Betten beziehen')
            ->and($copy->requires_photo)->toBeTrue()
            ->and($copy->reference_photo_path)->toStartWith('checklists/reference/'.$this->property->id.'/');
        Storage::disk('local')->assertExists($copy->reference_photo_path);
    });

    it('does not copy across companies', function () {
        $this->service->copyFrom($this->companyAdmin, $this->property, $this->foreignProperty, replace: false);
    })->throws(AuthorizationException::class);

    it('shows the checklist on the property page for admins', function () {
        $this->service->create($this->companyAdmin, $this->property, itemData(['title' => 'Spüle reinigen']));

        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->assertOk()
            ->assertSee('Spüle reinigen');
    });

    it('creates a point through the admin', function () {
        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->callTableAction('create', data: ['section' => 'Bad', 'title' => 'Spiegel putzen'])
            ->assertHasNoTableActionErrors();

        expect($this->property->checklistItems()->sole()->title)->toBe('Spiegel putzen');
    });
});

describe('import', function () {
    it('parses sections, hints and photo flags', function () {
        $rows = app(ChecklistImporter::class)->parse("# Küche\nArbeitsflächen abwischen\n- Besteck zählen | Soll: 5 | foto nötig | 5 min\n// Kommentar\n\n# Bad\nSpiegel putzen", []);

        expect($rows)->toHaveCount(3)
            ->and($rows[0])->toMatchArray(['section' => 'Küche', 'title' => 'Arbeitsflächen abwischen', 'hint' => null, 'requires_photo' => false])
            ->and($rows[1])->toMatchArray(['title' => 'Besteck zählen', 'hint' => 'Soll: 5', 'requires_photo' => true, 'target_minutes' => 5])
            ->and($rows[0]['target_minutes'])->toBeNull()
            ->and($rows[2]['section'])->toBe('Bad');
    });

    it('imports a ZIP with reference photos', function () {
        $zipPath = tempnam(sys_get_temp_dir(), 'ks').'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('liste/checkliste.txt', "# Wohnzimmer\nTisch decken | foto: Tisch.PNG");
        $zip->addFromString('liste/tisch.png', pngBytes());
        $zip->close();

        $rows = app(ChecklistImporter::class)->fromFile($zipPath, 'checkliste.zip');
        $count = $this->service->import($this->companyAdmin, $this->property, $rows, replace: false);

        $item = $this->property->checklistItems()->sole();
        expect($count)->toBe(1)->and($item->reference_photo_path)->not->toBeNull();
        Storage::disk('local')->assertExists($item->reference_photo_path);
    });

    it('rejects a photo that is not an image', function () {
        $rows = app(ChecklistImporter::class)->parse('Tisch decken | foto: tisch.png', ['tisch.png' => '<?php echo 1;']);

        $this->service->import($this->companyAdmin, $this->property, $rows, replace: false);
    })->throws(ValidationException::class);

    it('rejects references to missing photos', function () {
        app(ChecklistImporter::class)->parse('Tisch decken | foto: fehlt.jpg', []);
    })->throws(ValidationException::class);

    it('rejects empty files', function () {
        app(ChecklistImporter::class)->parse("# Nur Abschnitt\n\n", []);
    })->throws(ValidationException::class);
});

describe('working through a shift', function () {
    beforeEach(function () {
        $this->kitchen = $this->service->create($this->companyAdmin, $this->property, itemData());
        $this->bath = $this->service->create($this->companyAdmin, $this->property, itemData(['section' => 'Bad', 'title' => 'Bad fotografieren', 'requires_photo' => true]));
    });

    it('copies the template when the cleaner opens the checklist', function () {
        $this->actingAs($this->cleaner)
            ->get(route('app.checklist.show', $this->shift))
            ->assertOk()
            ->assertSee('Arbeitsflächen abwischen')
            ->assertSee('0 von 2 erledigt');

        // Once something is ticked, later template edits do not change the shift.
        $first = $this->shift->checklistItems()->first();
        $this->post(route('app.checklist.check', [$this->shift, $first]), ['checked' => true]);
        $this->service->update($this->companyAdmin, $this->kitchen, itemData(['title' => 'Geändert']));
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift))->assertOk();

        expect($this->shift->checklistItems()->pluck('title')->all())->toBe(['Arbeitsflächen abwischen', 'Bad fotografieren'])
            ->and($first->fresh()->isChecked())->toBeTrue();
    });

    it('shows guide times to the cleaner', function () {
        $this->service->update($this->companyAdmin, $this->kitchen, itemData(['target_minutes' => 50]));
        $this->service->update($this->companyAdmin, $this->bath, itemData(['section' => 'Bad', 'title' => 'Bad fotografieren', 'requires_photo' => true, 'target_minutes' => 25]));

        $this->actingAs($this->cleaner)
            ->get(route('app.checklist.show', $this->shift))
            ->assertOk()
            ->assertSee('ca. 50 Min.')
            ->assertSee('Richtwert 1 Std. 15 Min.');
    });

    it('follows the template until the first point is ticked', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift))->assertOk();
        $ids = $this->shift->checklistItems()->pluck('id')->all();

        // Opening again without changes keeps the same copy.
        $this->get(route('app.checklist.show', $this->shift))->assertOk();
        expect($this->shift->checklistItems()->pluck('id')->all())->toBe($ids);

        $this->service->update($this->companyAdmin, $this->kitchen, itemData(['title' => 'Geändert']));
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift))->assertOk()->assertSee('Geändert');
    });

    it('picks up a checklist added after the cleaner first opened the shift', function () {
        $shift = Shift::factory()->forProperty($this->second)->assignedTo($this->cleaner)->create();
        $this->cleaner->properties()->attach($this->second);

        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $shift))->assertOk()->assertSee('noch keine Checkliste');

        $rows = app(ChecklistImporter::class)->parse("# Küche\nSpüle reinigen", []);
        $this->service->import($this->companyAdmin, $this->second, $rows, replace: false);

        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $shift))->assertOk()->assertSee('Spüle reinigen')->assertSee('0 von 1 erledigt');
    });

    it('ticks and unticks a point', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->first();

        $this->postJson(route('app.checklist.check', [$this->shift, $item]), ['checked' => true])
            ->assertOk()
            ->assertJson(['checked' => true, 'done' => 1, 'total' => 2]);

        expect($item->fresh()->checked_by)->toBe($this->cleaner->id);

        $this->post(route('app.checklist.check', [$this->shift, $item]), ['checked' => false])->assertRedirect();
        expect($item->fresh()->checked_at)->toBeNull();
    });

    it('needs a photo for photo points', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->where('requires_photo', true)->sole();

        $this->postJson(route('app.checklist.check', [$this->shift, $item]), ['checked' => true])->assertStatus(422);

        $this->post(route('app.checklist.upload', [$this->shift, $item]), [
            'photo' => UploadedFile::fake()->image('bad.jpg', 400, 300),
        ])->assertRedirect();

        $item->refresh();
        expect($item->isChecked())->toBeTrue()->and($item->photo_path)->not->toBeNull();
        Storage::disk('local')->assertExists($item->photo_path);

        $this->get(route('app.checklist.photo', [$this->shift, $item]))->assertOk();
    });

    it('rejects uploads that are not images', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->where('requires_photo', true)->sole();

        // A real file, so the content is sniffed (fakes report the MIME type of their name).
        $path = tempnam(sys_get_temp_dir(), 'ks');
        file_put_contents($path, '<?php echo 1;');

        $this->post(route('app.checklist.upload', [$this->shift, $item]), [
            'photo' => new UploadedFile($path, 'bad.jpg', null, null, true),
        ])->assertRedirect()->assertSessionHas('notice');

        expect($item->fresh()->photo_path)->toBeNull();
    });

    it('says what is missing before the flat is ready', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));

        $this->post(route('app.checklist.complete', $this->shift))
            ->assertRedirect(route('app.checklist.show', $this->shift))
            ->assertSessionHas('notice', 'Noch offen: Arbeitsflächen abwischen, Bad fotografieren');

        expect($this->shift->fresh()->completed_at)->toBeNull();
    });

    it('reports the flat ready and locks the checklist', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $items = $this->shift->checklistItems()->get();
        $this->post(route('app.checklist.check', [$this->shift, $items[0]]), ['checked' => true]);
        $this->post(route('app.checklist.upload', [$this->shift, $items[1]]), ['photo' => UploadedFile::fake()->image('bad.png')]);
        $this->post(route('app.checklist.report', $this->shift), ['report' => 'Toaster defekt'])->assertRedirect();

        $this->post(route('app.checklist.complete', $this->shift))->assertRedirect(route('app.checklist.done', $this->shift));
        $this->get(route('app.checklist.done', $this->shift))->assertOk()->assertSee('Seeblick ist bereit für den nächsten Gast.');

        $shift = $this->shift->fresh();
        expect($shift->completed_at)->not->toBeNull()
            ->and($shift->completed_by)->toBe($this->cleaner->id)
            ->and($shift->cleaner_report)->toBe('Toaster defekt')
            ->and(ActivityLog::query()->where('event', 'completed')->count())->toBe(1);

        $this->postJson(route('app.checklist.check', [$this->shift, $items[0]]), ['checked' => false])->assertStatus(422);
        expect($items[0]->fresh()->isChecked())->toBeTrue();
    });

    it('saves an unsaved report when the flat is reported ready', function () {
        $empty = Shift::factory()->forProperty($this->second)->assignedTo($this->cleaner)->create();

        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $empty))->assertOk();
        $this->post(route('app.checklist.complete', $empty), ['report' => ' Toaster defekt '])
            ->assertRedirect(route('app.checklist.done', $empty));

        expect($empty->fresh()->isCompleted())->toBeTrue()
            ->and($empty->fresh()->cleaner_report)->toBe('Toaster defekt');

        // A second tap with other text changes nothing.
        $this->post(route('app.checklist.complete', $empty), ['report' => 'Anders'])->assertSessionHas('notice');
        expect($empty->fresh()->cleaner_report)->toBe('Toaster defekt');
    });

    it('keeps the report when points are still open', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));

        $this->post(route('app.checklist.complete', $this->shift), ['report' => 'Toaster defekt'])->assertSessionHas('incomplete');

        expect($this->shift->fresh()->completed_at)->toBeNull()
            ->and($this->shift->fresh()->cleaner_report)->toBe('Toaster defekt');
    });

    it('leaves a saved report alone when none is sent, and refuses one that is too long', function () {
        $empty = Shift::factory()->forProperty($this->second)->assignedTo($this->cleaner)->create();
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $empty))->assertOk();
        $this->service->saveReport($this->cleaner, $empty->fresh(), 'Toaster defekt');

        $this->post(route('app.checklist.complete', $empty), ['report' => str_repeat('x', 5001)])->assertSessionHas('notice');
        expect($empty->fresh()->isCompleted())->toBeFalse();

        $this->post(route('app.checklist.complete', $empty))->assertRedirect(route('app.checklist.done', $empty));
        expect($empty->fresh()->cleaner_report)->toBe('Toaster defekt');
    });

    it('answers a rejected photo with a message the page can show', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift))->assertSee('Foto wird gesendet ...');
        $item = $this->shift->checklistItems()->where('requires_photo', true)->sole();
        $path = tempnam(sys_get_temp_dir(), 'ks');
        file_put_contents($path, '<?php echo 1;');

        $this->post(route('app.checklist.upload', [$this->shift, $item]), [
            'photo' => new UploadedFile($path, 'bad.jpg', null, null, true),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonStructure(['errors']);
    });

    it('allows a flat without checklist to be reported ready', function () {
        $empty = Shift::factory()->forProperty($this->second)->assignedTo($this->cleaner)->create();

        $this->actingAs($this->cleaner)->post(route('app.checklist.complete', $empty))->assertRedirect(route('app.checklist.done', $empty));
        expect($empty->fresh()->isCompleted())->toBeTrue();
    });

    it('hides other shifts from cleaners', function () {
        $this->actingAs($this->colleague)->get(route('app.checklist.show', $this->shift))->assertNotFound();

        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->first();
        $this->actingAs($this->colleague)->post(route('app.checklist.check', [$this->shift, $item]), ['checked' => true])->assertNotFound();
        $this->actingAs($this->colleague)->post(route('app.checklist.complete', $this->shift))->assertNotFound();
    });

    it('does not mix items of other shifts', function () {
        $other = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->create();
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->first();

        $this->post(route('app.checklist.check', [$other, $item]), ['checked' => true])->assertNotFound();
    });

    it('closes cancelled shifts', function () {
        $cancelled = Shift::factory()->forProperty($this->property)->assignedTo($this->cleaner)->cancelled()->create();

        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $cancelled))->assertNotFound();
    });

    it('serves reference photos to the cleaners of the property only', function () {
        Storage::disk('local')->put('checklists/reference/'.$this->property->id.'/r.png', pngBytes());
        $this->service->update($this->companyAdmin, $this->kitchen, itemData(['reference_photo_path' => 'checklists/reference/'.$this->property->id.'/r.png']));

        $this->actingAs($this->cleaner)->get(route('checklist-items.photo', $this->kitchen))->assertOk();
        $this->actingAs($this->companyAdmin)->get(route('checklist-items.photo', $this->kitchen))->assertOk();
        $this->actingAs($this->foreignAdmin)->get(route('checklist-items.photo', $this->kitchen))->assertForbidden();

        $outsider = User::factory()->for($this->company)->cleaner()->create();
        $this->actingAs($outsider)->get(route('checklist-items.photo', $this->kitchen))->assertForbidden();
    });

    it('lets admins of the company see photos of a shift', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $item = $this->shift->checklistItems()->where('requires_photo', true)->sole();
        $this->post(route('app.checklist.upload', [$this->shift, $item]), ['photo' => UploadedFile::fake()->image('bad.png')]);

        $this->actingAs($this->companyAdmin)->get(route('app.checklist.photo', [$this->shift, $item]))->assertOk();
        $this->actingAs($this->foreignAdmin)->get(route('app.checklist.photo', [$this->shift, $item]))->assertNotFound();
    });

    it('shows the ticked points on the shift page for admins', function () {
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift));
        $this->post(route('app.checklist.check', [$this->shift, $this->shift->checklistItems()->first()]), ['checked' => true]);

        $this->actingAs($this->companyAdmin);
        Livewire::test(ShiftChecklistRelationManager::class, ['ownerRecord' => $this->shift, 'pageClass' => EditShift::class])
            ->assertOk()
            ->assertSee('Arbeitsflächen abwischen')
            ->assertSee('Erika Mustermann');
    });

    it('links the checklist from the shift card', function () {
        $this->actingAs($this->cleaner)
            ->get(route('app.home'))
            ->assertOk()
            ->assertSee(route('app.checklist.show', $this->shift));
    });
});

describe('interval points', function () {
    beforeEach(function () {
        $this->service->create($this->companyAdmin, $this->property, itemData());
        $this->baseboards = $this->service->create($this->companyAdmin, $this->property, itemData(['section' => 'Böden', 'title' => 'Fußleisten abstauben', 'repeat_every' => 3]));
    });

    it('stores the interval and validates it', function () {
        expect($this->baseboards->repeat_every)->toBe(3);

        expect(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['repeat_every' => 1])))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['repeat_every' => 101])))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['repeat_every' => 'jede'])))->toThrow(ValidationException::class);
    });

    it('leaves interval points out of the other cleanings', function () {
        // First cleaning of the property.
        $this->service->start($this->cleaner, $this->shift);

        expect($this->shift->checklistItems()->pluck('title')->all())->toBe(['Arbeitsflächen abwischen']);
    });

    it('adds interval points to every n-th cleaning', function () {
        completeCleanings($this->property, $this->cleaner, 2);

        $this->actingAs($this->cleaner)
            ->get(route('app.checklist.show', $this->shift))
            ->assertOk()
            ->assertSee('Fußleisten abstauben')
            ->assertSee('nur jede 3. Reinigung')
            ->assertSee('0 von 2 erledigt');

        expect($this->shift->checklistItems()->where('title', 'Fußleisten abstauben')->sole()->repeat_every)->toBe(3);
    });

    it('counts only completed cleanings of the same property', function () {
        completeCleanings($this->second, $this->cleaner, 2);
        Shift::factory()->count(2)->forProperty($this->property)->assignedTo($this->cleaner)->create();

        expect($this->service->cleaningNumber($this->shift))->toBe(1);

        completeCleanings($this->property, $this->cleaner, 5);
        expect($this->service->cleaningNumber($this->shift))->toBe(6);

        $this->service->start($this->cleaner, $this->shift);
        expect($this->shift->checklistItems()->count())->toBe(2);
    });

    it('updates an opened shift until the first tick when the number changes', function () {
        completeCleanings($this->property, $this->cleaner, 1);
        $this->service->start($this->cleaner, $this->shift);
        expect($this->shift->checklistItems()->count())->toBe(1);

        // Another cleaning is reported ready in the meantime: this is now the 3rd.
        completeCleanings($this->property, $this->cleaner, 1);
        $this->service->start($this->cleaner, $this->shift);
        expect($this->shift->checklistItems()->count())->toBe(2);
    });

    it('reads the interval from an import file', function () {
        $rows = app(ChecklistImporter::class)->parse("Fußleisten abstauben | alle 5\nKühlschrank abtauen | jede 10. Reinigung | 20 min\nBetten beziehen", []);

        expect(array_column($rows, 'repeat_every'))->toBe([5, 10, null])
            ->and($rows[1]['target_minutes'])->toBe(20)
            ->and($rows[1]['hint'])->toBeNull();

        $this->service->import($this->companyAdmin, $this->second, $rows, replace: false);
        expect($this->second->checklistItems()->pluck('repeat_every')->all())->toBe([5, 10, null]);
    });

    it('rejects an interval of 1 in an import file', function () {
        $rows = app(ChecklistImporter::class)->parse('Fußleisten abstauben | alle 1', []);
        $this->service->import($this->companyAdmin, $this->second, $rows, replace: false);
    })->throws(ValidationException::class);

    it('copies the interval to another property', function () {
        $this->service->copyFrom($this->companyAdmin, $this->second, $this->property, replace: true);

        expect($this->second->checklistItems()->pluck('repeat_every')->all())->toBe([null, 3]);
    });

    it('sets the interval in the admin', function () {
        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->assertSee('jede 3.')
            ->callTableAction('create', data: ['section' => 'Küche', 'title' => 'Kühlschrank abtauen', 'repeat_every' => 10])
            ->assertHasNoTableActionErrors();

        expect($this->property->checklistItems()->where('title', 'Kühlschrank abtauen')->sole()->repeat_every)->toBe(10);
    });
});

describe('reminders', function () {
    beforeEach(function () {
        $this->washer = $this->service->create($this->companyAdmin, $this->property, itemData([
            'section' => 'Ankommen', 'title' => 'Waschmaschine gestartet', 'reminder_minutes' => 90, 'reminder_text' => 'Wäsche in den Trockner legen',
        ]));
    });

    it('stores and validates the reminder', function () {
        expect($this->washer->reminder_minutes)->toBe(90)
            ->and($this->washer->reminder_text)->toBe('Wäsche in den Trockner legen');

        expect(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['reminder_minutes' => 0])))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['reminder_minutes' => 601])))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->create($this->companyAdmin, $this->property, itemData(['reminder_minutes' => 5, 'reminder_text' => str_repeat('x', 121)])))->toThrow(ValidationException::class);

        // A text without minutes means nothing and is dropped.
        $item = $this->service->create($this->companyAdmin, $this->property, itemData(['reminder_text' => 'Ohne Zeit']));
        expect($item->reminder_text)->toBeNull();
    });

    it('reads reminders from an import file', function () {
        $rows = app(ChecklistImporter::class)->parse("Waschmaschine starten | Baumwolle | erinnerung 90 min: Wäsche in den Trockner\nSpülmaschine starten | Erinnerung 45 Minuten\nBetten beziehen", []);

        expect(array_column($rows, 'reminder_minutes'))->toBe([90, 45, null])
            ->and(array_column($rows, 'reminder_text'))->toBe(['Wäsche in den Trockner', null, null])
            ->and($rows[0]['hint'])->toBe('Baumwolle')
            ->and($rows[0]['target_minutes'])->toBeNull();
    });

    it('shows the reminder only after the point is ticked', function () {
        $this->actingAs($this->cleaner)
            ->get(route('app.checklist.show', $this->shift))
            ->assertOk()
            ->assertSee('Erinnerung nach 1 Std. 30 Min.');

        $point = $this->shift->checklistItems()->sole();
        expect($point->reminderDueAt())->toBeNull();

        $this->travelTo(now()->setTime(10, 0));
        $this->post(route('app.checklist.check', [$this->shift, $point]), ['checked' => true]);

        expect($point->fresh()->reminderDueAt()->equalTo(now()->addMinutes(90)))->toBeTrue();

        $this->get(route('app.checklist.show', $this->shift))
            ->assertOk()
            ->assertSee('Wäsche in den Trockner legen')
            ->assertSee('um '.now()->addMinutes(90)->timezone(Shift::TIMEZONE)->format('H:i').' Uhr');

        $this->travel(91)->minutes();
        $this->get(route('app.checklist.show', $this->shift))->assertOk()->assertSee('jetzt fällig');
    });

    it('copies the reminder to another property', function () {
        $this->service->copyFrom($this->companyAdmin, $this->second, $this->property, replace: true);

        expect($this->second->checklistItems()->sole()->only(['reminder_minutes', 'reminder_text']))
            ->toBe(['reminder_minutes' => 90, 'reminder_text' => 'Wäsche in den Trockner legen']);
    });

    it('sets the reminder in the admin', function () {
        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->callTableAction('create', data: ['title' => 'Spülmaschine starten', 'reminder_minutes' => 45, 'reminder_text' => 'Spülmaschine ausräumen'])
            ->assertHasNoTableActionErrors();

        expect($this->property->checklistItems()->where('title', 'Spülmaschine starten')->sole()->reminder_minutes)->toBe(45);
    });
});

describe('gates and defects', function () {
    beforeEach(function () {
        $rows = app(ChecklistImporter::class)->parse(<<<'TXT'
            # Start
            Waschmaschine starten | zuerst
            # Wohnzimmer
            Ladekabel vorhanden | mangel
            Boden saugen
            TXT, []);
        $this->service->import($this->companyAdmin, $this->property, $rows, replace: true);
        $this->actingAs($this->cleaner)->get(route('app.checklist.show', $this->shift))->assertOk();
        [$this->gate, $this->cable, $this->floor] = $this->shift->checklistItems()->get()->all();
    });

    it('reads zuerst and mangel from an import file', function () {
        expect($this->property->checklistItems()->pluck('blocks_following')->all())->toBe([true, false, false])
            ->and($this->property->checklistItems()->pluck('allows_defect')->all())->toBe([false, true, false])
            ->and($this->gate->blocks_following)->toBeTrue()
            ->and($this->cable->allows_defect)->toBeTrue();
    });

    it('locks the following points until the gate is done', function () {
        $this->get(route('app.checklist.show', $this->shift))
            ->assertSee('Zuerst erledigen, dann geht es weiter')
            ->assertSee('Gesperrt: erst „Waschmaschine starten“ erledigen.', false);

        $this->postJson(route('app.checklist.check', [$this->shift, $this->floor]), ['checked' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('locked');
        expect($this->floor->fresh()->isChecked())->toBeFalse();

        $this->postJson(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true])
            ->assertOk()
            ->assertJson(['reload' => true, 'open' => 2]);

        $this->postJson(route('app.checklist.check', [$this->shift, $this->floor]), ['checked' => true])
            ->assertOk()
            ->assertJson(['reload' => false, 'open' => 1]);
    });

    it('lets the cleaner report a defect, which counts as done', function () {
        $this->post(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true]);

        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), [
            'note' => 'Kabel gebrochen',
            'photo' => UploadedFile::fake()->image('kabel.jpg'),
        ])->assertRedirect();

        $item = $this->cable->fresh();
        expect($item->hasDefect())->toBeTrue()
            ->and($item->isDone())->toBeTrue()
            ->and($item->defect_note)->toBe('Kabel gebrochen');
        Storage::disk('local')->assertExists($item->defect_photo_path);

        $this->get(route('app.checklist.defect.photo', [$this->shift, $item]))->assertOk();
        $this->get(route('app.checklist.show', $this->shift))->assertSee('Mangel gemeldet')->assertSee('Kabel gebrochen');
        expect(ActivityLog::query()->where('event', 'defect')->count())->toBe(1);

        $this->post(route('app.checklist.check', [$this->shift, $this->floor]), ['checked' => true]);
        $this->post(route('app.checklist.complete', $this->shift))->assertRedirect(route('app.checklist.done', $this->shift));
    });

    it('asks before a defect is taken back and says what gets lost', function () {
        $this->post(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true]);
        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'fehlt']);
        $id = 'mangel-weg-'.$this->cable->id;

        $this->get(route('app.checklist.show', $this->shift))
            ->assertSee('data-confirm="'.$id.'"', false)
            ->assertSee('<dialog id="'.$id.'"', false)
            ->assertSee('form="'.$id.'-form"', false)
            ->assertSee('Mangel zurücknehmen?')
            ->assertSee('Dein Text dazu wird gelöscht.');

        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'fehlt', 'photo' => UploadedFile::fake()->image('k.jpg')]);

        $this->get(route('app.checklist.show', $this->shift))->assertSee('Dein Text und das Foto dazu werden gelöscht.');
    });

    it('takes a defect back', function () {
        $this->post(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true]);
        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'fehlt', 'photo' => UploadedFile::fake()->image('k.jpg')]);
        $photo = $this->cable->fresh()->defect_photo_path;

        $this->post(route('app.checklist.defect.clear', [$this->shift, $this->cable]))->assertRedirect();

        $item = $this->cable->fresh();
        expect($item->hasDefect())->toBeFalse()->and($item->isChecked())->toBeFalse();
        Storage::disk('local')->assertMissing($photo);
    });

    it('allows defects only where the template says so', function () {
        $this->post(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true]);

        $this->post(route('app.checklist.defect', [$this->shift, $this->floor]), ['note' => 'Sauger kaputt'])
            ->assertRedirect()
            ->assertSessionHas('notice');

        expect($this->floor->fresh()->hasDefect())->toBeFalse();
    });

    it('keeps defects of other cleaners and locked points closed', function () {
        // Locked behind the gate.
        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'fehlt'])->assertSessionHas('notice');
        expect($this->cable->fresh()->hasDefect())->toBeFalse();

        $this->actingAs($this->colleague)
            ->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'fehlt'])
            ->assertNotFound();
        $this->get(route('app.checklist.defect.photo', [$this->shift, $this->cable]))->assertNotFound();
    });

    it('explains clearly why the flat cannot be reported ready', function () {
        $this->post(route('app.checklist.complete', $this->shift))->assertSessionHas('incomplete', true);

        $this->get(route('app.checklist.show', $this->shift))
            ->assertSee('Noch nicht fertig')
            ->assertSee('Es sind noch 3 Punkte offen.')
            ->assertSee('href="#punkt-'.$this->gate->id.'"', false);
    });

    it('shows defects to the landlord at the shift', function () {
        $this->post(route('app.checklist.check', [$this->shift, $this->gate]), ['checked' => true]);
        $this->post(route('app.checklist.defect', [$this->shift, $this->cable]), ['note' => 'Kabel gebrochen']);

        $this->actingAs($this->companyAdmin);
        Livewire::test(ShiftChecklistRelationManager::class, ['ownerRecord' => $this->shift, 'pageClass' => EditShift::class])
            ->assertSee('Kabel gebrochen')
            ->assertSee('1 Mangel an Punkten gemeldet.');
    });

    it('sets gate and defect in the admin', function () {
        $this->actingAs($this->companyAdmin);
        Livewire::test(ChecklistItemsRelationManager::class, ['ownerRecord' => $this->property, 'pageClass' => EditProperty::class])
            ->callTableAction('create', data: ['title' => 'Lüften', 'blocks_following' => true, 'allows_defect' => true])
            ->assertHasNoTableActionErrors();

        $item = $this->property->checklistItems()->where('title', 'Lüften')->sole();
        expect($item->blocks_following)->toBeTrue()->and($item->allows_defect)->toBeTrue();
    });

    it('knows which template points use the rarely needed settings', function (array $values, bool $expected) {
        expect((new ChecklistItem(['title' => 'Lüften', 'blocks_following' => false, ...$values]))->hasAdvancedSettings())->toBe($expected);
    })->with([
        'none' => [['target_minutes' => 5, 'allows_defect' => true], false],
        'interval' => [['repeat_every' => 5], true],
        'reminder' => [['reminder_minutes' => 90], true],
        'gate' => [['blocks_following' => true], true],
    ]);

    it('copies gate and defect flags to another property', function () {
        $this->service->copyFrom($this->companyAdmin, $this->second, $this->property, replace: true);

        expect($this->second->checklistItems()->pluck('blocks_following')->all())->toBe([true, false, false])
            ->and($this->second->checklistItems()->pluck('allows_defect')->all())->toBe([false, true, false]);
    });
});
