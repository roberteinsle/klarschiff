<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The checklist template of a property, in working order.
        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('section', 120)->nullable();
            $table->string('title', 500);
            $table->text('hint')->nullable();
            // Reference photo showing the target state (private disk).
            $table->string('reference_photo_path')->nullable();
            // The cleaner has to take a photo to tick this item.
            $table->boolean('requires_photo')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestampsTz();

            $table->index(['property_id', 'position']);
        });

        // One copy of the template per shift, so later edits do not change past cleanings.
        Schema::create('shift_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            // Source item, for the reference photo. Null once the template item is gone.
            $table->foreignId('checklist_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('section', 120)->nullable();
            $table->string('title', 500);
            $table->text('hint')->nullable();
            $table->boolean('requires_photo')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestampTz('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->timestampsTz();

            $table->index(['shift_id', 'position']);
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->timestampTz('checklist_started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            // Shortages, damage, anything the landlord should know.
            $table->text('cleaner_report')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by');
            $table->dropColumn(['checklist_started_at', 'completed_at', 'cleaner_report']);
        });
        Schema::dropIfExists('shift_checklist_items');
        Schema::dropIfExists('checklist_items');
    }
};
