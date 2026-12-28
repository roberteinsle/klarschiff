<?php

use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\LeftoverCleaner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->disk = Storage::fake('local');
});

it('removes leftovers of deleted records and nothing else', function () {
    $company = Company::factory()->create();
    $kept = User::factory()->for($company)->create(['name' => 'Max Muster', 'avatar_path' => 'avatars/max.png']);
    $kept->update(['avatar_path' => 'avatars/max-neu.png']);
    $gone = User::factory()->for($company)->create(['name' => 'Erika Mustermann', 'email' => 'erika@example.com', 'avatar_path' => 'avatars/erika.png']);
    $property = Property::factory()->for($company)->create();
    $shift = Shift::factory()->forProperty($property)->create();
    $goneShift = Shift::factory()->forProperty($property)->create();
    $item = ChecklistItem::factory()->forProperty($property)->create(['reference_photo_path' => 'checklists/reference/da.jpg']);
    $goneItem = ChecklistItem::factory()->forProperty($property)->create(['reference_photo_path' => 'checklists/reference/weg.jpg']);

    $keep = ['avatars/max.png', 'avatars/max-neu.png', "checklists/photos/{$shift->id}/a.jpg", 'checklists/reference/da.jpg', 'checklists/reference/unbekannt.jpg', 'checklists/photos/andere/a.jpg'];
    $remove = ['avatars/erika.png', "checklists/photos/{$goneShift->id}/a.jpg", 'checklists/reference/weg.jpg'];
    foreach ([...$keep, ...$remove] as $path) {
        $this->disk->put($path, 'x');
    }

    // Deleted the old way: the rows go, log and files stay.
    DB::table('users')->where('id', $gone->id)->delete();
    DB::table('shifts')->where('id', $goneShift->id)->delete();
    DB::table('checklist_items')->where('id', $goneItem->id)->delete();

    expect(app(LeftoverCleaner::class)->run())->toBe(['accounts' => 1, 'shifts' => 1, 'reference_photos' => 1]);

    foreach ($keep as $path) {
        expect($this->disk->exists($path))->toBeTrue($path);
    }
    foreach ($remove as $path) {
        expect($this->disk->exists($path))->toBeFalse($path);
    }

    $logs = ActivityLog::query()->get()->toJson();
    expect($logs)->not->toContain('Erika')->not->toContain('erika')->toContain('Max Muster')
        ->and(ActivityLog::query()->where('event', 'cleanup')->sole()->getAttribute('description'))->toContain('1 Konten');
});

it('touches no files when there is no user in the database', function () {
    $this->disk->put('checklists/photos/1/a.jpg', 'x');

    app(LeftoverCleaner::class)->run();

    expect($this->disk->exists('checklists/photos/1/a.jpg'))->toBeTrue()
        ->and(ActivityLog::query()->count())->toBe(0);
});
