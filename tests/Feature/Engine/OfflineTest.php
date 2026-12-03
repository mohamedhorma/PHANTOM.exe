<?php

namespace Tests\Feature\Engine;

use App\Models\Mission;
use App\Models\MissionSubmission;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OfflineTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_describes_the_installable_app(): void
    {
        app(Settings::class)->put('identity', ['name' => ['en' => 'Night Quest', 'fr' => 'Quête de nuit']]);

        $response = $this->get('/manifest.webmanifest')->assertOk();

        $this->assertStringStartsWith('application/manifest+json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', '/dashboard')
            ->assertJsonCount(3, 'icons');
        $this->assertContains($response->json('name'), ['Night Quest', 'Quête de nuit']);

        foreach ($response->json('icons') as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_precaches_the_shell_but_not_admin_pages(): void
    {
        $response = $this->get('/sw.js')->assertOk()->assertHeader('Service-Worker-Allowed', '/');
        $script = $response->getContent();

        $this->assertStringStartsWith('application/javascript', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('const VERSION = ', $script);
        $this->assertStringContainsString("addEventListener('fetch'", $script);

        preg_match('/^const PRECACHE = (.*);$/m', $script, $match);
        $precache = json_decode($match[1], true);
        $this->assertContains('/offline', $precache);

        if (is_file(public_path('build/manifest.json'))) {
            $this->assertNotEmpty(array_filter($precache, fn ($url) => str_starts_with($url, '/build/assets/')));
            $admin = collect(json_decode(file_get_contents(public_path('build/manifest.json')), true))
                ->filter(fn ($chunk, $source) => str_starts_with($source, 'resources/js/pages/admin/'))
                ->map(fn ($chunk) => '/build/'.$chunk['file']);
            $this->assertEmpty(array_intersect($admin->all(), $precache));
        }
    }

    public function test_disabled_offline_mode_ships_a_worker_that_removes_itself(): void
    {
        app(Settings::class)->put('offline', ['enabled' => false]);

        $script = $this->get('/sw.js')->assertOk()->getContent();

        $this->assertStringContainsString('unregister()', $script);
        $this->assertStringNotContainsString('PRECACHE', $script);
        $this->get('/dashboard')->assertRedirect(); // guests still redirected, nothing else changes
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('rel="manifest"', false);
    }

    public function test_offline_fallback_page_is_public_and_translated(): void
    {
        $this->get('/offline')->assertOk()->assertSee(__('ui.offline.title'))->assertSee('engine-offline', false);
    }

    public function test_feature_flags_and_saved_content_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('rel="manifest"', false)
            ->assertInertia(fn (Assert $page) => $page->where('modes.offline', true)->where('modes.offline_missions', true));

        $this->actingAs($user)->get('/offline/saved')->assertInertia(fn (Assert $page) => $page->component('offline/index'));

        app(Settings::class)->put('offline', ['enabled' => false]);

        $this->actingAs($user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('modes.offline', false)->where('modes.offline_missions', false));
        $this->actingAs($user)->get('/offline/saved')->assertNotFound();
    }

    public function test_admin_can_change_offline_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page->where('settings.offline', ['enabled' => true, 'missions' => true]));

        $this->actingAs($admin)->put('/admin/settings/offline', ['enabled' => true, 'missions' => false])->assertSessionHasNoErrors();
        $this->assertFalse(app(Settings::class)->get('offline.missions'));

        $this->actingAs($admin)->put('/admin/settings/offline', ['enabled' => 'maybe', 'missions' => false])->assertSessionHasErrors('enabled');
        $this->actingAs(User::factory()->editor()->create())->put('/admin/settings/offline', ['enabled' => false, 'missions' => false])->assertForbidden();
    }

    /** What the offline queue does when the connection is back (resources/js/lib/offline/queue.ts). */
    public function test_queued_submission_is_counted_once_however_often_it_is_sent(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->quiz()->create(['xp_reward' => 50]);
        $clientId = (string) Str::uuid();
        $payload = ['client_id' => $clientId, 'answers' => ['q1' => 'b', 'q2' => ['a', 'c']]];
        $url = "/missions/{$mission->slug}/submissions";

        $this->actingAs($user)->post($url, $payload, ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('passed', true)
            ->assertJsonPath('xp_awarded', 50)
            ->assertJsonPath('duplicate', false);

        // The response was lost and the queue sends the same answer again.
        $this->actingAs($user)->post($url, $payload, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('passed', true)
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, MissionSubmission::query()->count());
        $this->assertSame(50, (int) $user->xpTransactions()->sum('amount'));
    }

    public function test_refused_and_unauthenticated_syncs_get_json_reasons(): void
    {
        $user = User::factory()->create();
        $first = Mission::factory()->create();
        $locked = Mission::factory()->create();
        $locked->dependencies()->attach($first);
        $payload = ['client_id' => (string) Str::uuid()];

        // Locked since the answer was given: a conflict the player sees, with the reason.
        $this->actingAs($user)->post("/missions/{$locked->slug}/submissions", $payload, ['Accept' => 'application/json'])
            ->assertForbidden()
            ->assertJsonPath('message', __('ui.missions.locked'));

        $this->actingAs($user)->post("/missions/{$first->slug}/submissions", ['client_id' => 'not-a-uuid'], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('client_id');

        auth()->logout();
        $this->post("/missions/{$first->slug}/submissions", $payload, ['Accept' => 'application/json'])->assertUnauthorized();
        $this->assertSame(0, MissionSubmission::query()->count());
    }
}
