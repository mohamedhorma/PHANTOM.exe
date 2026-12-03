<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * World map mode: a replaceable background with locations placed in
 * percentages, optionally linked to missions (which decide locking).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('world_maps', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->foreignId('background_media_id')->nullable()->constrained('media')->nullOnDelete();
            // Aspect ratio of the background (any unit).
            $table->unsignedInteger('width')->default(1600);
            $table->unsignedInteger('height')->default(1000);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('map_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('world_map_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->json('name');
            $table->json('description')->nullable();
            // Marker position in % of the map (0–100).
            $table->decimal('x', 5, 2);
            $table->decimal('y', 5, 2);
            // Optional clickable area: [[x, y], ...] in % of the map.
            $table->json('zone')->nullable();
            $table->string('icon', 40)->nullable();
            $table->foreignId('mission_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['world_map_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_locations');
        Schema::dropIfExists('world_maps');
    }
};
