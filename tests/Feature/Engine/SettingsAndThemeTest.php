<?php

namespace Tests\Feature\Engine;

use App\Models\Article;
use App\Models\Mission;
use App\Models\User;
use App\Services\Settings;
use App\Services\Theme;
use App\Services\UiTranslations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsAndThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_overrides_are_merged_over_config_defaults(): void
    {
        $settings = app(Settings::class);
        $settings->put('modes', ['story' => true]);
        $settings->put('gamification', ['level_thresholds' => [10, 20]]);

        $this->assertTrue($settings->get('modes.story'));
        $this->assertTrue($settings->get('modes.platform'));
        // Lists are replaced, not merged with the defaults.
        $this->assertSame([10, 20], $settings->get('gamification.level_thresholds'));

        $settings->reset('modes');
        $this->assertFalse($settings->get('modes.story'));
    }

    public function test_new_config_defaults_apply_without_clearing_the_cache(): void
    {
        app(Settings::class)->put('modes', ['story' => true]);
        app(Settings::class)->all(); // warms the cache

        config(['engine.settings.identity.name.en' => 'Renamed in config']);
        app()->forgetScopedInstances();

        $this->assertSame('Renamed in config', app(Settings::class)->get('identity.name.en'));
        $this->assertTrue(app(Settings::class)->get('modes.story'));
    }

    public function test_theme_css_accepts_colours_and_drops_anything_else(): void
    {
        app(Settings::class)->put('theme', [
            'preset' => 'ocean',
            'radius' => '1rem;}body{display:none',
            'colors' => ['light' => [
                'primary' => '#7c3aed',
                'secondary' => 'red;}</style><script>alert(1)</script>',
                'not-a-token' => '#000',
            ]],
        ]);

        $css = app(Theme::class)->css();

        $this->assertStringContainsString('--primary:#7c3aed;', $css);
        $this->assertStringContainsString('--secondary:hsl(174, 72%, 33%);', $css); // from the preset
        $this->assertStringNotContainsString('script', $css);
        $this->assertStringNotContainsString('not-a-token', $css);
        $this->assertStringNotContainsString('display:none', $css);
    }

    public function test_page_shell_renders_theme_and_identity(): void
    {
        app(Settings::class)->put('identity', ['name' => ['fr' => 'Mon Événement', 'en' => 'My Event']]);
        app(Settings::class)->put('theme', ['colors' => ['light' => ['primary' => '#123456']]]);

        $this->get('/')
            ->assertSee('<title inertia>Mon Événement</title>', false)
            ->assertSee('--primary:#123456;', false)
            ->assertSee('cairo:400,500,600', false)
            ->assertInertia(fn (Assert $page) => $page->where('name', 'Mon Événement')->where('identity.logo', '/images/logo.webp'));
    }

    public function test_disabled_mode_routes_answer_404(): void
    {
        Route::middleware(['web', 'mode:story'])->get('/_test/story', fn () => 'story')->name('story.index');

        $this->get('/_test/story')->assertNotFound();

        app(Settings::class)->put('modes', ['story' => true]);
        $this->get('/_test/story')->assertOk();
    }

    /** A stand-in for the map module, which arrives in a later phase. */
    private function registerMapRoute(): void
    {
        Route::middleware('web')->get('/_test/map', fn () => 'map')->name('map.index');
        // Names given after registration are only indexed on refresh.
        Route::getRoutes()->refreshNameLookups();
    }

    public function test_navigation_hides_disabled_modes_and_admin_links(): void
    {
        $this->registerMapRoute();

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('navigation.main.0.key', 'dashboard')
            ->where('navigation.main', fn ($items) => collect($items)->pluck('key')->doesntContain('map.index'))
            ->where('navigation.admin', [])
        );
    }

    public function test_navigation_shows_enabled_modes_and_admin_links(): void
    {
        $this->registerMapRoute();
        app(Settings::class)->put('modes', ['map' => true]);

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('navigation.main', fn ($items) => collect($items)->pluck('key')->contains('map.index'))
            ->where('navigation.admin', fn ($items) => collect($items)->pluck('key')->all() === ['admin.index', 'admin.media.index', 'admin.translations.index', 'admin.settings.edit', 'admin.users.index'])
            ->where('modes.map', true)
        );
    }

    public function test_gamification_summary_is_shared_only_when_enabled(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('gamification.level', 1));

        app(Settings::class)->put('gamification', ['enabled' => false]);
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('gamification', null));
    }

    public function test_ui_translation_overrides_win_over_lang_files(): void
    {
        app(UiTranslations::class)->override('fr', 'nav.dashboard', 'Accueil');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('translations.nav.dashboard', 'Accueil')
            ->where('translations.nav.users', 'Utilisateurs')
        );
    }

    public function test_translatable_attributes_fall_back_sensibly(): void
    {
        $mission = Mission::factory()->make(['title' => ['en' => 'Hello', 'ar' => 'مرحبا']]);

        $this->assertSame('مرحبا', $mission->translate('title', 'ar'));
        $this->assertSame('Hello', $mission->translate('title', 'fr')); // fallback locale (en)

        $article = Article::factory()->make(['title' => ['ar' => 'فقط']]);
        $this->assertSame('فقط', $article->translate('title', 'fr')); // first available
    }

    public function test_published_scope_hides_drafts_and_scheduled_content(): void
    {
        Article::factory()->create(['slug' => 'live']);
        Article::factory()->create(['slug' => 'later', 'published_at' => now()->addDay()]);
        Article::factory()->create(['slug' => 'draft', 'status' => 'draft']);

        $this->assertSame(['live'], Article::query()->published()->pluck('slug')->all());
    }
}
