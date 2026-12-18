<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row: operator details for the imprint and privacy policy (admin → Rechtliches).
        Schema::create('legal_settings', function (Blueprint $table) {
            $table->id();
            $table->jsonb('details');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_settings');
    }
};
