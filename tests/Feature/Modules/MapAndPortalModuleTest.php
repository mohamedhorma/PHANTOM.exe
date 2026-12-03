<?php

namespace Tests\Feature\Modules;

use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Mission;
use App\Models\User;
use App\Models\WorldMap;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MapAndPortalModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->put('modes', ['map' => true, 'portal' => true]);
    }

    private function map(string $slug = 'world'): WorldMap
    {
        return WorldMap::query()->create(['slug' => $slug, 'title' => ['en' => 'World'], 'status' => 'published', 'published_at' => now()->subMinute()]);
    }

    public function test_location_state_comes_from_linked_missions(): void
    {
        $user = User::factory()->create();
        $first = Mission::factory()->create();
        $second = Mission::factory()->create();
        $second->dependencies()->attach($first);
        $draft = Mission::factory()->draft()->create();

        $map = $this->map();
        $map->locations()->createMany([
            ['slug' => 'info', 'name' => ['en' => 'Info'], 'x' => 10, 'y' => 10, 'sort' => 1],
            ['slug' => 'one', 'name' => ['en' => 'One'], 'x' => 20, 'y' => 20, 'mission_id' => $first->id, 'sort' => 2,
                'zone' => [[0, 0], [150, 0], [10, 10], ['x', 1]]],
            ['slug' => 'two', 'name' => ['en' => 'Two'], 'x' => 30, 'y' => 30, 'mission_id' => $second->id, 'sort' => 3],
            ['slug' => 'secret', 'name' => ['en' => 'Secret'], 'x' => 40, 'y' => 40, 'mission_id' => $draft->id, 'sort' => 4],
        ]);

        $this->actingAs($user)->get('/map/world')->assertInertia(fn (Assert $page) => $page
            ->component('map/show')
            ->has('locations', 3)
            ->where('locations.0.state', 'info')
            ->where('locations.1.state', 'available')
            ->where('locations.1.zone', [[0, 0], [100, 0], [10, 10]])
            ->where('locations.2.state', 'locked')
            ->where('progress', ['completed' => 0, 'total' => 2])
        );

        $this->actingAs($user)->post("/missions/{$first->slug}/submissions");

        $this->actingAs($user)->get('/map/world')->assertInertia(fn (Assert $page) => $page
            ->where('locations.1.state', 'completed')
            ->where('locations.2.state', 'available')
            ->where('progress', ['completed' => 1, 'total' => 2])
        );
    }

    public function test_map_index_opens_a_single_map_directly(): void
    {
        $user = User::factory()->create();
        $this->map('only');

        $this->actingAs($user)->get('/map')->assertRedirect('/map/only');

        $this->map('second');
        $this->actingAs($user)->get('/map')->assertInertia(fn (Assert $page) => $page->component('map/index')->has('maps', 2));
    }

    public function test_map_mode_can_be_switched_off(): void
    {
        $this->map();
        app(Settings::class)->put('modes', ['map' => false]);

        $this->actingAs(User::factory()->create())->get('/map/world')->assertNotFound();
    }

    public function test_portal_searches_every_language_and_filters_by_category(): void
    {
        $user = User::factory()->create();
        $news = Category::factory()->create(['slug' => 'news']);
        Article::factory()->create(['slug' => 'water', 'title' => ['fr' => 'L’eau potable', 'ar' => 'مياه الشرب'], 'category_id' => $news->id]);
        Article::factory()->create(['slug' => 'energy', 'title' => ['fr' => 'Énergie solaire']]);
        Article::factory()->create(['slug' => 'draft', 'title' => ['fr' => 'Énergie cachée'], 'status' => 'draft']);

        $this->actingAs($user)->get('/articles?q='.urlencode('مياه'))->assertInertia(fn (Assert $page) => $page
            ->component('portal/index')
            ->has('articles.data', 1)
            ->where('articles.data.0.slug', 'water')
        );

        $this->actingAs($user)->get('/articles?q='.urlencode('Énergie'))->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 1)
            ->where('articles.data.0.slug', 'energy')
        );

        $this->actingAs($user)->get('/articles?category=news')->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 1)
            ->where('categories.0.slug', 'news')
            ->where('categories.0.count', 1)
            ->where('total', 2)
        );

        // LIKE wildcards in the search are taken literally.
        $this->actingAs($user)->get('/articles?q=%25')->assertInertia(fn (Assert $page) => $page->has('articles.data', 0));
    }

    public function test_portal_paginates(): void
    {
        Article::factory()->count(11)->create();

        $this->actingAs(User::factory()->create())->get('/articles?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 2)
            ->where('articles.current_page', 2)
            ->where('articles.last_page', 2)
        );
    }

    public function test_article_page_renders_blocks_with_media(): void
    {
        $media = Media::query()->create(['disk' => 'public', 'path' => 'image/x.png', 'original_name' => 'x.png', 'mime_type' => 'image/png', 'size' => 10, 'type' => 'image', 'alt' => ['fr' => 'Une image']]);
        $article = Article::factory()->create(['slug' => 'story']);
        $article->blocks()->createMany([
            ['type' => 'image', 'sort' => 1, 'data' => ['media_id' => $media->id, 'caption' => ['fr' => 'Légende']]],
            ['type' => 'rich_text', 'sort' => 2, 'data' => ['html' => '<a href="javascript:alert(1)" onclick="x()">lien</a>']],
        ]);
        Article::factory()->create(['slug' => 'other']);

        $this->actingAs(User::factory()->create())->get('/articles/story')->assertInertia(fn (Assert $page) => $page
            ->component('portal/article')
            ->where('article.blocks.0.data.caption', 'Légende')
            ->where('article.blocks.0.data.media.alt', 'Une image')
            ->missing('article.blocks.0.data.media_id')
            ->where('article.blocks.1.data.html', '<a>lien</a>')
            ->has('related', 1)
        );

        $this->actingAs(User::factory()->create())->get('/articles/nope')->assertNotFound();
    }
}
