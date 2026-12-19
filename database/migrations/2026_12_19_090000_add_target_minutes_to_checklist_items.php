<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guide time in minutes for a point; shown to the cleaner, summed per checklist.
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_minutes')->nullable()->after('requires_photo');
        });

        Schema::table('shift_checklist_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_minutes')->nullable()->after('requires_photo');
        });
    }

    public function down(): void
    {
        Schema::table('shift_checklist_items', fn (Blueprint $table) => $table->dropColumn('target_minutes'));
        Schema::table('checklist_items', fn (Blueprint $table) => $table->dropColumn('target_minutes'));
    }
};
