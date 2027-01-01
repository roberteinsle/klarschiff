<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 16);
            $table->string('inviter_name', 60)->nullable();
            $table->timestampsTz();
        });

        Schema::create('invitation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 60);
            $table->string('last_name', 60);
            $table->string('email')->index();
            $table->string('phone', 50)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 16)->index();
            // SHA-256 of the token, never the plain token
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampsTz();
        });

        // A double click must not create (and mail) the same request twice.
        DB::statement("CREATE UNIQUE INDEX invitation_requests_pending_email ON invitation_requests (email) WHERE status = 'pending'");
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_requests');
        Schema::dropIfExists('registration_settings');
    }
};
