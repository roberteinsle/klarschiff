<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Interval tasks: a point with repeat_every = 5 is only part of every 5th cleaning of the property.
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('repeat_every')->nullable()->after('target_minutes');
        });

        // Copied into the shift so the cleaner sees why the point is there this time.
        Schema::table('shift_checklist_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('repeat_every')->nullable()->after('target_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('shift_checklist_items', fn (Blueprint $table) => $table->dropColumn('repeat_every'));
        Schema::table('checklist_items', fn (Blueprint $table) => $table->dropColumn('repeat_every'));
    }
};
