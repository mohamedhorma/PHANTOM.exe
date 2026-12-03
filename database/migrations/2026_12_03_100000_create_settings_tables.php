<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Runtime overrides of config/engine.php, one row per group (modes, theme, identity, gamification).
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('value');
            $table->timestamps();
        });

        // Admin-edited interface strings, layered over lang/{locale}/ui.php.
        Schema::create('ui_translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 8);
            $table->string('key', 191);
            $table->text('value');
            $table->timestamps();

            $table->unique(['locale', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ui_translations');
        Schema::dropIfExists('settings');
    }
};
