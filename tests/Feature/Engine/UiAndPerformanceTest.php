<?php

namespace Tests\Feature\Engine;

use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\Settings;
use App\Services\Theme;
use App\Support\Contrast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

/** Phase 6: error pages, readable theme colours, image optimisation, account screens. */
class UiAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_translated_error_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('error')
                ->where('status', 404)
                ->where('title', __('ui.errors.404.title'))
                ->has('site.name'));

        // Unknown URLs go through the web middleware, so the chosen language applies.
        $this->withSession(['locale' => 'fr'])->get('/no-such-page')
            ->assertInertia(fn (Assert $page) => $page->where('title', 'Page introuvable'));
    }

    public function test_forbidden_page_uses_the_error_page_but_json_stays_json(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->get('/admin')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 403));

        $this->actingAs($player)->getJson('/admin/media')->assertForbidden()->assertJsonStructure(['message']);
    }

    public function test_server_errors_show_the_error_page_only_without_debug(): void
    {
        Route::middleware('web')->get('/test-boom', fn () => throw new RuntimeException('boom'));

        config(['app.debug' => false]);
        $this->get('/test-boom')
            ->assertStatus(500)
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500));

        config(['app.debug' => true]);
        $this->assertStringNotContainsString('"component":"error"', $this->get('/test-boom')->assertStatus(500)->getContent());
    }

    public function test_contrast_ratios_and_readable_text(): void
    {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(Contrast::ratio('#1f6aaf', '#fff'), Contrast::ratio('rgb(31, 106, 175)', 'hsl(0, 0%, 100%)'), 0.05);
        $this->assertSame(Contrast::DARK_TEXT, Contrast::textOn('hsl(38, 92%, 45%)'));
        $this->assertSame(Contrast::LIGHT_TEXT, Contrast::textOn('hsl(220 80% 20%)'));
        $this->assertNull(Contrast::textOn('oklch(0.6 0.1 200)'));
    }

    public function test_theme_adds_readable_text_only_where_none_is_given(): void
    {
        $settings = app(Settings::class);
        $settings->put('theme', ['preset' => 'sunset', 'colors' => ['light' => ['primary' => '#fde047'], 'dark' => ['primary' => '#fde047', 'primary-foreground' => '#ff0000']]]);

        $colors = app(Theme::class)->colors();

        $this->assertSame(Contrast::DARK_TEXT, $colors['light']['secondary-foreground']); // amber preset secondary
        $this->assertSame(Contrast::DARK_TEXT, $colors['light']['primary-foreground']);   // light yellow override
        $this->assertSame('#ff0000', $colors['dark']['primary-foreground']);              // explicit choice kept
        $this->assertArrayNotHasKey('ring-foreground', $colors['light']);                 // only real token pairs
    }

    public function test_large_photos_are_scaled_down_on_upload(): void
    {
        Storage::fake('public');
        config(['engine.media.max_image_dimension' => 1000]);

        $large = app(MediaLibrary::class)->store(UploadedFile::fake()->image('wide.jpg', 3000, 1500));
        $this->assertSame([1000, 500], [$large->width, $large->height]);
        $this->assertSame([1000, 500], array_slice(getimagesize(Storage::disk('public')->path($large->path)), 0, 2));
        $this->assertSame(Storage::disk('public')->size($large->path), $large->size);

        $small = app(MediaLibrary::class)->store(UploadedFile::fake()->image('small.png', 800, 600));
        $this->assertSame([800, 600], [$small->width, $small->height]);

        config(['engine.media.max_image_dimension' => null]);
        $kept = app(MediaLibrary::class)->store(UploadedFile::fake()->image('kept.jpg', 3000, 1500));
        $this->assertSame([3000, 1500], [$kept->width, $kept->height]);
    }

    public function test_remember_me_is_sent_with_the_login(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true]);

        $response->assertRedirect();
        $this->assertNotNull(collect($response->headers->getCookies())->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_')));
    }

    public function test_home_page_is_built_from_identity_and_modes(): void
    {
        app(Settings::class)->put('modes', ['map' => false]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('identity.name')
            ->where('modes.map', false)
            ->where('modes.platform', true));
    }
}
