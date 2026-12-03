<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Article;
use App\Models\Badge;
use App\Models\Mission;
use App\Models\Page;
use App\Models\Story;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One resolved settings array per request (or queued job).
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Role::Admin->abilities() as $ability) {
            Gate::define($ability, fn (User $user) => in_array($ability, ($user->role ?? Role::User)->abilities(), true));
        }

        // Store short, stable names in polymorphic columns instead of class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'mission' => Mission::class,
            'article' => Article::class,
            'page' => Page::class,
            'badge' => Badge::class,
            'story' => Story::class,
        ]);
    }
}
