<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_modes_can_be_switched_but_not_all_off(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings/modes', ['platform' => true, 'story' => true, 'map' => false, 'portal' => false])
            ->assertSessionHasNoErrors();

        $this->assertTrue(app(Settings::class)->get('modes.story'));
        $this->actingAs($this->admin)->get('/stories')->assertOk();

        $this->actingAs($this->admin)
            ->put('/admin/settings/modes', ['platform' => false, 'story' => false, 'map' => false, 'portal' => false])
            ->assertSessionHasErrors('modes');
        $this->assertTrue(app(Settings::class)->get('modes.story'));

        $this->actingAs($this->admin)->delete('/admin/settings/modes');
        $this->assertFalse(app(Settings::class)->get('modes.story'));
    }

    public function test_theme_colors_are_validated_and_replaced(): void
    {
        $theme = fn (array $light) => ['preset' => 'ocean', 'font' => 'inter', 'radius' => '0.75rem', 'colors' => ['light' => $light, 'dark' => []]];

        $this->actingAs($this->admin)->put('/admin/settings/theme', $theme(['primary' => '#7c3aed', 'accent' => '#eeeeee']))->assertSessionHasNoErrors();
        $this->assertSame(['primary' => '#7c3aed', 'accent' => '#eeeeee'], app(Settings::class)->get('theme.colors.light'));

        // A removed override disappears instead of being merged back.
        $this->actingAs($this->admin)->put('/admin/settings/theme', $theme(['primary' => '#7c3aed']));
        $this->assertSame(['primary' => '#7c3aed'], app(Settings::class)->get('theme.colors.light'));

        $this->actingAs($this->admin)->put('/admin/settings/theme', $theme(['primary' => 'red;}</style>']))->assertSessionHasErrors('colors.light.primary');
        $this->actingAs($this->admin)->put('/admin/settings/theme', [...$theme([]), 'radius' => '1vh'])->assertSessionHasErrors('radius');
        $this->actingAs($this->admin)->put('/admin/settings/theme', [...$theme([]), 'preset' => 'nope'])->assertSessionHasErrors('preset');

        $this->actingAs($this->admin)->get('/dashboard')->assertOk();
    }

    public function test_identity_and_gamification_settings(): void
    {
        $logo = Media::query()->create(['disk' => 'public', 'path' => 'image/logo.png', 'original_name' => 'logo.png', 'mime_type' => 'image/png', 'size' => 1, 'type' => 'image']);

        $this->actingAs($this->admin)
            ->put('/admin/settings/identity', ['name' => ['fr' => 'Mon défi', 'en' => '', 'ar' => 'تحدي'], 'tagline' => ['fr' => ''], 'logo' => $logo->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/admin/settings')->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings')
            ->where('name', 'Mon défi')
            ->where('identity.logo', fn ($url) => str_ends_with($url, 'image/logo.png'))
            ->where('settings.identity.logo', $logo->id)
            ->where('settings.identity.name.ar', 'تحدي')
        );

        $this->actingAs($this->admin)->put('/admin/settings/identity', ['name' => ['fr' => '']])->assertSessionHasErrors('name');

        $this->actingAs($this->admin)
            ->put('/admin/settings/gamification', ['enabled' => true, 'leaderboard' => false, 'level_thresholds' => [100, 50]])
            ->assertSessionHasErrors('level_thresholds');
        $this->actingAs($this->admin)
            ->put('/admin/settings/gamification', ['enabled' => true, 'leaderboard' => false, 'level_thresholds' => ['50', '150']])
            ->assertSessionHasNoErrors();
        $this->assertSame([50, 150], app(Settings::class)->get('gamification.level_thresholds'));
        $this->actingAs($this->admin)->get('/leaderboard')->assertNotFound();
    }

    public function test_interface_strings_can_be_overridden_and_restored(): void
    {
        $this->actingAs($this->admin)->get('/admin/translations?search=dashboard&group=nav')->assertInertia(fn (Assert $page) => $page
            ->component('admin/translations')
            ->where('rows.data.0.key', 'nav.dashboard')
            ->where('rows.data.0.values.en.default', 'Dashboard')->where('translations.nav.translations', __('ui.nav.translations'))
        );

        $this->actingAs($this->admin)
            ->put('/admin/translations', ['key' => 'nav.dashboard', 'values' => ['fr' => 'QG', 'en' => 'Dashboard', 'ar' => '']])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('translations.nav.dashboard', 'QG'));
        $this->assertDatabaseCount('ui_translations', 1); // unchanged values are not stored

        $this->actingAs($this->admin)->put('/admin/translations', ['key' => 'nav.dashboard', 'values' => ['fr' => '']]);
        $this->assertDatabaseCount('ui_translations', 0);

        $this->actingAs($this->admin)->put('/admin/translations', ['key' => 'nav', 'values' => ['fr' => 'x']])->assertSessionHasErrors('key');
        $this->actingAs($this->admin)->put('/admin/translations', ['key' => 'made.up', 'values' => ['fr' => 'x']])->assertSessionHasErrors('key');
    }

    public function test_media_library_uploads_lists_and_deletes(): void
    {
        Storage::fake('public');
        $editor = User::factory()->editor()->create();
        Media::query()->create(['disk' => 'local', 'path' => 'x.pdf', 'original_name' => 'answer.pdf', 'mime_type' => 'application/pdf', 'size' => 1, 'type' => 'document']);

        // The form picker uploads with fetch and expects JSON back.
        $response = $this->actingAs($editor)
            ->postJson('/admin/media', ['files' => [UploadedFile::fake()->image('cover.png', 40, 20)], 'types' => ['image']])
            ->assertCreated()
            ->assertJsonPath('data.0.name', 'cover.png')
            ->assertJsonPath('data.0.width', 40);
        $media = Media::query()->findOrFail($response->json('data.0.id'));
        Storage::disk('public')->assertExists($media->path);

        $this->actingAs($editor)->postJson('/admin/media', ['files' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], 'types' => ['image']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('files.0');

        $this->actingAs($editor)->getJson('/admin/media?type[]=image')->assertJsonCount(1, 'data');
        $this->actingAs($editor)->get('/admin/media')->assertInertia(fn (Assert $page) => $page
            ->component('admin/media/index')
            ->where('media.total', 1) // the private player upload is not listed
        );

        $this->actingAs($editor)->put("/admin/media/{$media->id}", ['alt' => ['fr' => 'Couverture']])->assertSessionHasNoErrors();
        $this->assertSame(['fr' => 'Couverture'], $media->fresh()->alt);

        $this->actingAs($editor)->delete("/admin/media/{$media->id}");
        $this->assertModelMissing($media);
        Storage::disk('public')->assertMissing($media->path);

        $private = Media::query()->where('disk', 'local')->first();
        $this->actingAs($editor)->delete("/admin/media/{$private->id}")->assertNotFound();
    }
}
