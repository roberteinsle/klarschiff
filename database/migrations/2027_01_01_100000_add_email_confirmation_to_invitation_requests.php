<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_requests', function (Blueprint $table) {
            // Null for requests from before the confirmation existed.
            $table->timestampTz('confirmed_at')->nullable();
        });

        Schema::table('registration_settings', function (Blueprint $table) {
            $table->string('inviter_last_name', 60)->nullable();
        });

        // One waiting request per address, whether confirmed or not.
        DB::statement('DROP INDEX invitation_requests_pending_email');
        DB::statement("CREATE UNIQUE INDEX invitation_requests_waiting_email ON invitation_requests (email) WHERE status IN ('pending', 'unconfirmed')");
    }

    public function down(): void
    {
        // The code before this migration does not know the status.
        DB::table('invitation_requests')->where('status', 'unconfirmed')->delete();
        DB::statement('DROP INDEX invitation_requests_waiting_email');
        DB::statement("CREATE UNIQUE INDEX invitation_requests_pending_email ON invitation_requests (email) WHERE status = 'pending'");

        Schema::table('registration_settings', fn (Blueprint $table) => $table->dropColumn('inviter_last_name'));
        Schema::table('invitation_requests', fn (Blueprint $table) => $table->dropColumn('confirmed_at'));
    }
};
