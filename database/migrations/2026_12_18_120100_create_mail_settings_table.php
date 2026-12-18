<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            // NULL = platform-wide settings used for system mails (login links etc.)
            $table->foreignId('company_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('host');
            $table->unsignedInteger('port')->default(587);
            $table->string('encryption', 10)->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('from_address');
            $table->string('from_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
