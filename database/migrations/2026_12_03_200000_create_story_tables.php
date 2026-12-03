<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Story mode: data-driven branching stories. Dialogue lines and choices live
 * in JSON on each scene, so stories are content, never React components.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->foreignId('avatar_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('color', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('start_scene')->nullable();
            $table->unsignedInteger('xp_reward')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('story_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->json('title');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('story_scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('story_chapters')->nullOnDelete();
            $table->string('key');
            $table->json('title')->nullable();
            $table->foreignId('background_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('transition', 20)->default('fade');
            // [{"character": "guide", "text": {"fr": "..."}}]
            $table->json('lines')->nullable();
            // [{"id": "left", "label": {"fr": "..."}, "to": "scene-key"}]; no label = "Continue"
            $table->json('choices')->nullable();
            // The scene's choices open once this mission is completed.
            $table->foreignId('mission_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_ending')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['story_id', 'key']);
        });

        Schema::create('story_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->string('scene_key');
            $table->json('history');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'story_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_progress');
        Schema::dropIfExists('story_scenes');
        Schema::dropIfExists('story_chapters');
        Schema::dropIfExists('stories');
        Schema::dropIfExists('characters');
    }
};
