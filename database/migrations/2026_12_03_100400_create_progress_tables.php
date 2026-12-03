<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Current state of one user on one mission.
        Schema::create('mission_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16);
            $table->unsignedInteger('best_score')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'mission_id']);
            $table->index(['user_id', 'status']);
        });

        // Every submission (history). client_id makes offline re-sends idempotent.
        Schema::create('mission_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();
            $table->json('payload')->nullable();
            $table->boolean('passed');
            $table->unsignedInteger('score')->nullable();
            $table->json('feedback')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'client_id']);
            $table->index(['user_id', 'mission_id']);
        });

        // XP ledger. One award per (user, source) so retries never double-count.
        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('source_type', 64);
            $table->unsignedBigInteger('source_id');
            $table->string('reason', 64);
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'source_type', 'source_id']);
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon', 64)->nullable();
            // {"type": "xp", "min": 100} | {"type": "missions_completed", "min": 3} | {"type": "mission", "slug": "..."}
            $table->json('criteria');
            $table->timestamps();
        });

        Schema::create('badge_user', function (Blueprint $table) {
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at');

            $table->primary(['badge_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_user');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('xp_transactions');
        Schema::dropIfExists('mission_submissions');
        Schema::dropIfExists('mission_progress');
    }
};
