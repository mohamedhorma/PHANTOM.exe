<?php

namespace Tests\Feature\Admin;

use App\Admin\AdminResources;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_reach_any_admin_screen(): void
    {
        $user = User::factory()->create();

        foreach (['/admin', '/admin/content/missions', '/admin/media', '/admin/settings', '/admin/translations', '/admin/users'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->post('/admin/content/missions', [])->assertForbidden();
    }

    public function test_editors_manage_content_but_not_settings_or_accounts(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get('/admin')->assertOk();
        $this->actingAs($editor)->get('/admin/content/stories')->assertOk();
        $this->actingAs($editor)->get('/admin/media')->assertOk();

        $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
        $this->actingAs($editor)->put('/admin/settings/modes', ['platform' => true])->assertForbidden();
        $this->actingAs($editor)->get('/admin/translations')->assertForbidden();
        $this->actingAs($editor)->get('/admin/users')->assertForbidden();

        $this->actingAs($editor)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('auth.can', ['manageContent' => true, 'manageSettings' => false, 'manageUsers' => false])
            ->where('navigation.admin', fn ($items) => collect($items)->pluck('key')->all() === ['admin.index', 'admin.media.index'])
        );
    }

    public function test_every_registered_resource_lists_and_opens_its_form(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (array_keys(app(AdminResources::class)->all()) as $key) {
            $this->actingAs($admin)->get("/admin/content/{$key}")->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('admin/resources/index')
                ->where('resource.key', $key)
                ->has('columns')
            );
            $this->actingAs($admin)->get("/admin/content/{$key}/create")->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('admin/resources/form')
                ->where('record', null)
                ->has('fields')
            );
        }

        $this->actingAs($admin)->get('/admin/content/nonsense')->assertNotFound();
        $this->actingAs($admin)->get('/admin/content/missions/999/edit')->assertNotFound();
    }

    public function test_overview_counts_content_by_module(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertInertia(fn (Assert $page) => $page
            ->component('admin/index')
            ->where('groups.0.key', 'content')
            ->where('groups.0.items.0.key', 'pages')
            ->where('groups.0.items.0.count', 0)
            ->where('stats.users', 1)
        );
    }
}
