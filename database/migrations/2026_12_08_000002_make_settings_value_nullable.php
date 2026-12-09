<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Optional settings (WhatsApp number, analytics ids) can be cleared in the panel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->json('value')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->json('value')->nullable(false)->change());
    }
};
