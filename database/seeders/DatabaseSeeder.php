<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Property;
use App\Models\User;
use App\Services\ChecklistImporter;
use App\Services\ChecklistService;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only. Uses invented people and example.com.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->superAdmin()->create([
            'name' => 'Max Mustermann',
            'email' => 'admin@example.com',
        ]);

        $company = Company::factory()->create([
            'name' => 'Ferienhof Muster',
            'slug' => 'ferienhof-muster',
        ]);

        User::factory()->for($company)->create([
            'role' => UserRole::CompanyAdmin,
            'name' => 'Erika Mustermann',
            'email' => 'erika@example.com',
        ]);

        $properties = Property::factory()->count(5)->for($company)->sequence(
            ['name' => 'Wohnung Seeblick'],
            ['name' => 'Wohnung Hafen'],
            ['name' => 'Wohnung Dom'],
            ['name' => 'Wohnung Garten'],
            ['name' => 'Wohnung Insel'],
        )->create();

        // Invented example checklist (database/seeders/data/beispiel-checkliste.txt).
        $admin = User::query()->where('email', 'erika@example.com')->firstOrFail();
        $rows = app(ChecklistImporter::class)->parse((string) file_get_contents(__DIR__.'/data/beispiel-checkliste.txt'), []);
        app(ChecklistService::class)->import($admin, $properties->first(), $rows, replace: false);

        $cleaner = User::factory()->for($company)->cleaner()->create([
            'name' => 'Lisa Beispiel',
            'email' => 'lisa@example.com',
        ]);
        $cleaner->properties()->attach($properties->take(2)->pluck('id'));

        User::factory()->for($company)->cleaner()->create([
            'name' => 'Tom Beispiel',
            'email' => 'tom@example.com',
            'assigned_to_all_properties' => true,
        ]);
    }
}
