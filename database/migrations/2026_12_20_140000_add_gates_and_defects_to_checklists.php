<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // blocks_following: the points after this one stay locked until it is done (e.g. start the washing machine first).
        // allows_defect: the cleaner can report a defect right at this point instead of ticking it.
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->boolean('blocks_following')->default(false)->after('repeat_every');
            $table->boolean('allows_defect')->default(false)->after('blocks_following');
        });

        Schema::table('shift_checklist_items', function (Blueprint $table) {
            $table->boolean('blocks_following')->default(false)->after('repeat_every');
            $table->boolean('allows_defect')->default(false)->after('blocks_following');
            $table->text('defect_note')->nullable();
            $table->string('defect_photo_path')->nullable();
            $table->timestampTz('defect_reported_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shift_checklist_items', fn (Blueprint $table) => $table->dropColumn([
            'blocks_following', 'allows_defect', 'defect_note', 'defect_photo_path', 'defect_reported_at',
        ]));
        Schema::table('checklist_items', fn (Blueprint $table) => $table->dropColumn(['blocks_following', 'allows_defect']));
    }
};
