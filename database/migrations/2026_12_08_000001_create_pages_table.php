<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('title', 120);
            $table->string('seo_description', 160)->nullable();
            $table->longText('body');
            $table->timestamps();
        });

        foreach (require database_path('data/pages.php') as $slug => [$title, $description, $body]) {
            DB::table('pages')->insert([
                'slug' => $slug, 'title' => $title, 'seo_description' => $description, 'body' => $body,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
