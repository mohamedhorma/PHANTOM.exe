<?php

namespace Tests\Feature\Modules;

use App\Models\Article;
use App\Models\Badge;
use App\Models\Mission;
use App\Models\Page;
use App\Models\User;
use App\Notifications\LevelReached;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlatformModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_progress_and_next_missions(): void
    {
        $user = User::factory()->create();
        $first = Mission::factory()->create(['sort' => 1]);
        $second = Mission::factory()->create(['sort' => 2]);
        $second->dependencies()->attach($first);
        Mission::factory()->draft()->create();

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats', ['missions' => 2, 'completed' => 0, 'available' => 1])
            ->has('next', 1)
            ->where('next.0.slug', $first->slug)
            ->missing('next.0.config')
            ->has('activity', 0)
        );
    }

    public function test_missions_can_be_searched_and_filtered(): void
    {
        $user = User::factory()->create();
        $quiz = Mission::factory()->quiz()->create(['title' => ['fr' => 'Sécurité réseau', 'en' => 'Network security']]);
        $locked = Mission::factory()->create(['title' => ['fr' => 'Étape deux']]);
        $locked->dependencies()->attach($quiz);

        // Accent- and case-insensitive search in the current language (fr).
        $this->actingAs($user)->get('/missions?q=securite')->assertInertia(fn (Assert $page) => $page
            ->component('missions/index')
            ->has('missions', 1)
            ->where('missions.0.slug', $quiz->slug)
        );

        $this->actingAs($user)->get('/missions?status=locked')->assertInertia(fn (Assert $page) => $page
            ->has('missions', 1)
            ->where('missions.0.slug', $locked->slug)
            ->where('counts', ['available' => 1, 'completed' => 0, 'locked' => 1])
        );

        $this->actingAs($user)->get('/missions?type=quiz')->assertInertia(fn (Assert $page) => $page->has('missions', 1));
        $this->actingAs($user)->get('/missions?type=nonsense')->assertSessionHasErrors('type');
    }

    public function test_mission_page_localizes_config_and_hides_answers(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->quiz()->create();

        $this->actingAs($user)->get("/missions/{$mission->slug}")->assertInertia(fn (Assert $page) => $page
            ->component('missions/show')
            ->where('mission.config.questions.0.prompt', 'Q1')
            ->where('mission.config.questions.0.options.1.label', 'B')
            ->missing('mission.config.questions.0.answer')
            ->where('mission.locked', false)
        );
    }

    public function test_locked_mission_page_lists_requirements(): void
    {
        $user = User::factory()->create();
        $first = Mission::factory()->create();
        $second = Mission::factory()->create();
        $second->dependencies()->attach($first);

        $this->actingAs($user)->get("/missions/{$second->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('mission.locked', true)
            ->where('requirements.0.slug', $first->slug)
            ->where('requirements.0.completed', false)
        );
    }

    public function test_reading_mission_embeds_its_article(): void
    {
        $article = Article::factory()->create(['slug' => 'guide']);
        $article->blocks()->create(['type' => 'rich_text', 'sort' => 1, 'data' => ['html' => ['fr' => '<p>Bonjour<script>alert(1)</script></p>']]]);
        $mission = Mission::factory()->create(['config' => ['article' => 'guide']]);

        $this->actingAs(User::factory()->create())->get("/missions/{$mission->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('article.slug', 'guide')
            ->where('article.blocks.0.data.html', '<p>Bonjour</p>')
        );
    }

    public function test_draft_mission_page_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())->get('/missions/'.Mission::factory()->draft()->create()->slug)->assertNotFound();
    }

    public function test_mission_catalogue_follows_platform_mode_but_mission_pages_do_not(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->create();
        app(Settings::class)->put('modes', ['platform' => false]);

        $this->actingAs($user)->get('/missions')->assertNotFound();
        $this->actingAs($user)->get("/missions/{$mission->slug}")->assertOk();
    }

    public function test_leaderboard_ranks_players_and_follows_gamification_settings(): void
    {
        [$alice, $bob] = User::factory()->count(2)->create();
        $mission = Mission::factory()->create(['xp_reward' => 120]);
        $this->actingAs($alice)->post("/missions/{$mission->slug}/submissions");

        $this->actingAs($bob)->get('/leaderboard')->assertInertia(fn (Assert $page) => $page
            ->component('leaderboard')
            ->where('entries.0.user_id', $alice->id)
            ->where('entries.0.level', 2)
            ->where('me.rank', null)
        );

        $this->actingAs($alice)->get('/leaderboard')->assertInertia(fn (Assert $page) => $page->where('me.rank', 1)->where('me.xp', 120));

        app(Settings::class)->put('gamification', ['leaderboard' => false]);
        $this->actingAs($alice)->get('/leaderboard')->assertNotFound();
    }

    public function test_content_pages_render_published_pages_only(): void
    {
        $page = Page::factory()->create(['slug' => 'rules']);
        $page->blocks()->create(['type' => 'callout', 'sort' => 1, 'data' => ['tone' => 'info', 'text' => ['fr' => 'Bonjour', 'en' => 'Hello']]]);
        Page::factory()->create(['slug' => 'hidden', 'status' => 'draft']);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/pages/rules')->assertInertia(fn (Assert $p) => $p
            ->component('pages/show')
            ->where('page.blocks.0.data.text', 'Bonjour')
        );
        $this->actingAs($user)->get('/pages/hidden')->assertNotFound();
    }

    public function test_badges_and_levels_create_notifications_that_can_be_read(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->create(['xp_reward' => 150]);
        Badge::factory()->create(['name' => ['fr' => 'Premiers pas', 'en' => 'First steps'], 'criteria' => ['type' => 'missions_completed', 'min' => 1]]);

        $this->actingAs($user)->post("/missions/{$mission->slug}/submissions");

        $this->assertSame(2, $user->notifications()->count());
        $this->assertTrue($user->notifications()->get()->contains(fn ($n) => $n->type === LevelReached::class && $n->data['level'] === 2));

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unread', 2)
            ->where('notifications.items', fn ($items) => collect($items)->pluck('text')->contains('Nouveau badge obtenu : Premiers pas'))
        );

        $this->actingAs($user)->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_no_gamification_notifications_when_it_is_disabled(): void
    {
        app(Settings::class)->put('gamification', ['enabled' => false]);
        $user = User::factory()->create();
        Badge::factory()->create();

        $this->actingAs($user)->post('/missions/'.Mission::factory()->create(['xp_reward' => 500])->slug.'/submissions');

        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(1, $user->badges()->count()); // still recorded
    }
}
