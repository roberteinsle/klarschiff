<?php

use App\Services\LeftoverCleaner;
use Illuminate\Database\Migrations\Migration;

/**
 * Once: accounts, shifts and properties deleted before version 2026-12-28 left
 * personal data in the activity log and photo files on the disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(LeftoverCleaner::class)->run();
    }

    public function down(): void
    {
        // Deleted on purpose, nothing to restore.
    }
};
