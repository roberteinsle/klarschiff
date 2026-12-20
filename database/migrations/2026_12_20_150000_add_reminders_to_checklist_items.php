<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reminder after a point is ticked, e.g. "Wäsche in den Trockner" 90 minutes after starting the washer.
        foreach (['checklist_items', 'shift_checklist_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedSmallInteger('reminder_minutes')->nullable();
                $table->string('reminder_text', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['shift_checklist_items', 'checklist_items'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['reminder_minutes', 'reminder_text']));
        }
    }
};
