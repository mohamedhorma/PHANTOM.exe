<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('instructions')->nullable();
            $table->string('type', 16)->index();
            $table->string('difficulty', 16)->default('easy');
            $table->unsignedInteger('xp_reward')->default(0);
            $table->unsignedInteger('time_limit_seconds')->nullable();
            // Type-specific settings: quiz questions, puzzle answer, external URL, upload rules...
            $table->json('config')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('mission_dependencies', function (Blueprint $table) {
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('depends_on_id')->constrained('missions')->cascadeOnDelete();

            $table->primary(['mission_id', 'depends_on_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_dependencies');
        Schema::dropIfExists('missions');
    }
};
