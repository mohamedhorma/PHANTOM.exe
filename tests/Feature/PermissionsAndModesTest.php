<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Mission;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Guards over the whole route table, so a route added later without the
 * right protection makes the suite fail, plus the role and mode matrices.
 */
class PermissionsAndModesTest extends TestCase
{
    use RefreshDatabase;

    /** Routes anyone may call (guest pages and the installable-app files). */
    private const PUBLIC = ['/', 'locale', 'manifest.webmanifest', 'sw.js', 'offline', '{fallbackPlaceholder}'];

    /** @return list<RoutingRoute> */
    private function appRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => in_array('web', $route->gatherMiddleware(), true))
            ->values()
            ->all();
    }

    public function test_every_private_route_requires_authentication(): void
    {
        foreach ($this->appRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            if (in_array($route->uri(), self::PUBLIC, true) || in_array('guest', $middleware, true) || str_starts_with($route->uri(), 'storage/')) {
                continue;
            }

            $this->assertContains('auth', $middleware, "Route [{$route->uri()}] is reachable without signing in.");
        }
    }

    public function test_every_admin_route_requires_a_management_ability(): void
    {
        $admin = collect($this->appRoutes())->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), 'admin'));
        $this->assertNotEmpty($admin);

        foreach ($admin as $route) {
            $abilities = array_filter($route->gatherMiddleware(), fn (string $m) => str_starts_with($m, 'can:manage-'));
            $this->assertNotEmpty($abilities, "Admin route [{$route->uri()}] has no can:manage-* check.");
        }
    }

    public function test_mode_routes_are_guarded_by_their_mode(): void
    {
        $expected = ['stories' => 'mode:story', 'map' => 'mode:map', 'articles' => 'mode:portal', 'leaderboard' => 'mode:leaderboard', 'offline/saved' => 'mode:offline'];

        foreach ($this->appRoutes() as $route) {
            foreach ($expected as $prefix => $guard) {
                if ($route->uri() === $prefix || str_starts_with($route->uri(), $prefix.'/')) {
                    $this->assertContains($guard, $route->gatherMiddleware(), "Route [{$route->uri()}] is not switched off with its mode.");
                }
            }
        }
    }

    /** @return array<string, array{0: string|null, 1: array<string, int>}> */
    public static function roles(): array
    {
        return [
            'guest' => [null, ['/admin' => 302, '/admin/content/missions' => 302, '/admin/media' => 302, '/admin/settings' => 302, '/admin/translations' => 302, '/admin/users' => 302, '/dashboard' => 302]],
            'player' => ['user', ['/admin' => 403, '/admin/content/missions' => 403, '/admin/media' => 403, '/admin/settings' => 403, '/admin/translations' => 403, '/admin/users' => 403, '/dashboard' => 200]],
            'editor' => ['editor', ['/admin' => 200, '/admin/content/missions' => 200, '/admin/media' => 200, '/admin/settings' => 403, '/admin/translations' => 403, '/admin/users' => 403, '/dashboard' => 200]],
            'admin' => ['admin', ['/admin' => 200, '/admin/content/missions' => 200, '/admin/media' => 200, '/admin/settings' => 200, '/admin/translations' => 200, '/admin/users' => 200, '/dashboard' => 200]],
        ];
    }

    /** @param array<string, int> $expected */
    #[DataProvider('roles')]
    public function test_role_matrix(?string $role, array $expected): void
    {
        if ($role !== null) {
            $factory = User::factory();
            $this->actingAs(match ($role) {
                'admin' => $factory->admin()->create(),
                'editor' => $factory->editor()->create(),
                default => $factory->create(),
            });
        }

        $actual = collect($expected)->map(fn (int $status, string $url) => $this->get($url)->getStatusCode())->all();

        $this->assertSame($expected, $actual);
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function modes(): array
    {
        return [
            'platform' => ['platform', 'missions.index', '/missions'],
            'story' => ['story', 'story.index', '/stories'],
            'map' => ['map', 'map.index', '/map'],
            'portal' => ['portal', 'portal.index', '/articles'],
        ];
    }

    #[DataProvider('modes')]
    public function test_each_mode_can_be_switched_off_alone(string $mode, string $navKey, string $url): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->create();
        Article::factory()->create();
        app(Settings::class)->put('modes', ['platform' => true, 'story' => true, 'map' => true, 'portal' => true]);

        $this->actingAs($user)->get($url)->assertSuccessful();

        app(Settings::class)->put('modes', [$mode => false]);

        $nav = fn (Assert $page) => $page->where('navigation.main', fn ($items) => collect($items)->pluck('key')->doesntContain($navKey))
            ->where("modes.{$mode}", false);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia($nav);

        // The catalogue of the platform mode goes away, but missions stay playable from other modes.
        $this->actingAs($user)->get($url)->assertNotFound();
        $this->actingAs($user)->get("/missions/{$mission->slug}")->assertOk();

        foreach (array_diff_key(self::modes(), [$mode => true]) as [$other, , $otherUrl]) {
            $this->actingAs($user)->get($otherUrl)->assertSuccessful();
        }
    }
}
