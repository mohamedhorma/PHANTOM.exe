<?php

namespace Tests\Feature\Admin;

use App\Models\Article;
use App\Models\Media;
use App\Models\Mission;
use App\Models\Page;
use App\Models\Story;
use App\Models\StoryScene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContentAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function quizMission(array $overrides = []): array
    {
        return [
            'title' => ['fr' => 'Sécurité réseau', 'en' => '', 'ar' => 'أمن الشبكات'],
            'slug' => '',
            'type' => 'quiz',
            'difficulty' => 'medium',
            'xp_reward' => '120',
            'time_limit_seconds' => '',
            'config' => [
                'pass_percent' => '50',
                'show_corrections' => true,
                'questions' => [[
                    'id' => 'q1',
                    'prompt' => ['fr' => 'Quel port ?', 'en' => '', 'ar' => ''],
                    'answer' => ['b'],
                    'options' => [['id' => 'a', 'label' => ['fr' => '21']], ['id' => 'b', 'label' => ['fr' => '443']]],
                ]],
            ],
            'status' => 'published',
            'sort' => '',
            ...$overrides,
        ];
    }

    public function test_creating_a_mission_normalizes_the_form(): void
    {
        $first = Mission::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/content/missions', $this->quizMission(['dependencies' => [(string) $first->id]]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $mission = Mission::query()->where('slug', 'securite-reseau')->firstOrFail();
        $this->assertSame(['fr' => 'Sécurité réseau', 'ar' => 'أمن الشبكات'], $mission->title);
        $this->assertSame(120, $mission->xp_reward);
        $this->assertNull($mission->time_limit_seconds);
        $this->assertSame(0, $mission->sort);
        $this->assertSame(['b'], $mission->config['questions'][0]['answer']);
        $this->assertSame(['fr' => 'Quel port ?'], $mission->config['questions'][0]['prompt']);
        $this->assertTrue($mission->config['show_corrections']);
        $this->assertSame([$first->id], $mission->dependencies()->pluck('missions.id')->all());

        // The player side still works with what the form stored.
        $player = User::factory()->create();
        $this->actingAs($player)->post("/missions/{$first->slug}/submissions");
        $this->actingAs($player)->post("/missions/{$mission->slug}/submissions", ['answers' => ['q1' => 'b']])->assertSessionHas('missionResult.passed', true);

        // Same title again: the generated slug gets a suffix.
        $this->actingAs($this->admin)->post('/admin/content/missions', $this->quizMission())->assertSessionHasNoErrors();
        $this->assertTrue(Mission::query()->where('slug', 'securite-reseau-2')->exists());
    }

    public function test_mission_form_rejects_inconsistent_data(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/content/missions', $this->quizMission(['title' => ['fr' => ' ', 'en' => '']]))
            ->assertSessionHasErrors('title');

        $config = $this->quizMission()['config'];
        $config['questions'][0]['answer'] = ['z'];
        $this->actingAs($this->admin)
            ->post('/admin/content/missions', $this->quizMission(['config' => $config]))
            ->assertSessionHasErrors('config.questions.0.answer');

        $this->actingAs($this->admin)
            ->post('/admin/content/missions', $this->quizMission(['config' => ['questions' => []]]))
            ->assertSessionHasErrors('config.questions');

        $this->assertSame(0, Mission::query()->count());
    }

    public function test_dependency_cycles_are_refused(): void
    {
        $a = Mission::factory()->create();
        $b = Mission::factory()->create();
        $b->dependencies()->attach($a);

        $this->actingAs($this->admin)
            ->put("/admin/content/missions/{$a->id}", [...$this->quizMission(['slug' => $a->slug]), 'dependencies' => [$b->id]])
            ->assertSessionHasErrors('dependencies');
    }

    public function test_edit_form_presents_stored_values_and_keeps_unknown_config(): void
    {
        $mission = Mission::factory()->quiz()->create();

        $this->actingAs($this->admin)->get("/admin/content/missions/{$mission->id}/edit")->assertInertia(fn (Assert $page) => $page
            ->where('record.id', $mission->id)
            ->where('values.title.en', $mission->title['en'])
            ->where('values.title.ar', '')
            ->where('values.type', 'quiz')
            ->where('values.config.questions.0.answer', ['b'])
            ->where('values.config.questions.0.prompt.en', 'Q1')
            ->where('values.status', 'published')
        );

        // A custom mission keeps whatever JSON its module needs.
        $this->actingAs($this->admin)
            ->put("/admin/content/missions/{$mission->id}", [...$this->quizMission(['slug' => $mission->slug]), 'type' => 'custom', 'config' => ['module' => 'robot', 'levels' => [1, 2]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(['module' => 'robot', 'levels' => [1, 2]], $mission->fresh()->config);
    }

    public function test_list_searches_filters_and_sorts(): void
    {
        Mission::factory()->quiz()->create(['title' => ['fr' => 'Énigme réseau'], 'sort' => 2]);
        Mission::factory()->create(['title' => ['fr' => 'Lecture'], 'sort' => 1]);
        Mission::factory()->draft()->create(['title' => ['fr' => 'Brouillon'], 'sort' => 3]);

        $this->actingAs($this->admin)->get('/admin/content/missions?search='.urlencode('Énigme'))->assertInertia(fn (Assert $page) => $page
            ->where('rows.total', 1)
            ->where('rows.data.0.title', 'Énigme réseau')
        );
        $this->actingAs($this->admin)->get('/admin/content/missions?filter[status]=draft')->assertInertia(fn (Assert $page) => $page->where('rows.total', 1));
        $this->actingAs($this->admin)->get('/admin/content/missions?filter[type]=quiz')->assertInertia(fn (Assert $page) => $page->where('rows.total', 1));
        $this->actingAs($this->admin)->get('/admin/content/missions?sort=sort&direction=desc')->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.title', 'Brouillon')
            ->where('rows.data.0._url', null)
            ->where('rows.data.1._url', fn ($url) => str_starts_with($url, '/missions/'))
        );
        $this->actingAs($this->admin)->get('/admin/content/missions?sort=password')->assertSessionHasErrors('sort');
    }

    public function test_pages_save_ordered_content_blocks(): void
    {
        $image = Media::query()->create(['disk' => 'public', 'path' => 'image/a.png', 'original_name' => 'a.png', 'mime_type' => 'image/png', 'size' => 1, 'type' => 'image']);
        $private = Media::query()->create(['disk' => 'local', 'path' => 'image/b.png', 'original_name' => 'b.png', 'mime_type' => 'image/png', 'size' => 1, 'type' => 'image']);

        $form = fn (int $mediaId) => [
            'title' => ['fr' => 'À propos'],
            'status' => 'published',
            'blocks' => [
                ['type' => 'image', 'data' => ['media_id' => $mediaId, 'caption' => ['fr' => 'Légende']]],
                ['type' => 'rich_text', 'data' => ['html' => ['fr' => '<p>Bonjour</p>', 'en' => '']]],
                ['type' => 'stats', 'data' => ['items' => [['label' => ['fr' => 'Équipes'], 'value' => '42']]]],
            ],
        ];

        $this->actingAs($this->admin)->post('/admin/content/pages', $form($private->id))->assertSessionHasErrors('blocks.0.data.media_id');
        $this->actingAs($this->admin)->post('/admin/content/pages', $form($image->id))->assertSessionHasNoErrors();

        $page = Page::query()->where('slug', 'a-propos')->firstOrFail();
        $this->assertSame(['image', 'rich_text', 'stats'], $page->blocks->pluck('type')->all());
        $this->assertSame(['html' => ['fr' => '<p>Bonjour</p>']], $page->blocks[1]->data);
        $this->assertSame(['items' => [['label' => ['fr' => 'Équipes'], 'value' => '42']]], $page->blocks[2]->data);

        $this->actingAs($this->admin)->get("/admin/content/pages/{$page->id}/edit")->assertInertia(fn (Assert $p) => $p
            ->where('values.blocks.0.data.media_id', $image->id)
            ->where("media.{$image->id}.url", fn ($url) => str_ends_with($url, 'image/a.png'))
        );

        // Saving again replaces the blocks instead of adding to them.
        $this->actingAs($this->admin)->put("/admin/content/pages/{$page->id}", [...$form($image->id), 'slug' => 'a-propos', 'blocks' => []]);
        $this->assertSame(0, $page->blocks()->count());

        $this->actingAs($this->admin)->get('/pages/a-propos')->assertOk();
    }

    public function test_scene_choices_must_lead_to_scenes_of_the_same_story(): void
    {
        $story = Story::query()->create(['slug' => 'tale', 'title' => ['en' => 'Tale'], 'status' => 'published']);
        $other = Story::query()->create(['slug' => 'other', 'title' => ['en' => 'Other']]);
        $story->scenes()->create(['key' => 'start', 'sort' => 1]);
        $other->scenes()->create(['key' => 'elsewhere', 'sort' => 1]);
        $foreignChapter = $other->chapters()->create(['title' => ['en' => 'One']]);

        $scene = fn (array $overrides = []) => [
            'story_id' => $story->id,
            'key' => 'middle',
            'transition' => 'fade',
            'lines' => [['character' => '', 'text' => ['en' => 'Hello']]],
            'choices' => [['id' => 'back', 'to' => 'start', 'label' => ['en' => 'Back']]],
            ...$overrides,
        ];

        $this->actingAs($this->admin)->post('/admin/content/scenes', $scene(['choices' => [['id' => 'x', 'to' => 'elsewhere']]]))->assertSessionHasErrors('choices.0.to');
        $this->actingAs($this->admin)->post('/admin/content/scenes', $scene(['chapter_id' => $foreignChapter->id]))->assertSessionHasErrors('chapter_id');
        $this->actingAs($this->admin)->post('/admin/content/scenes', $scene(['key' => 'start']))->assertSessionHasErrors('key');

        // A choice may lead to the scene being created; the same key is fine in another story.
        $this->actingAs($this->admin)->post('/admin/content/scenes', $scene(['choices' => [['id' => 'stay', 'to' => 'middle']]]))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/content/scenes', $scene(['story_id' => $other->id, 'key' => 'start', 'choices' => []]))->assertSessionHasNoErrors();

        $created = StoryScene::query()->where('story_id', $story->id)->where('key', 'middle')->firstOrFail();
        $this->assertSame([['text' => ['en' => 'Hello']]], $created->lines);
        $this->assertSame([['id' => 'stay', 'to' => 'middle']], $created->choices);
    }

    public function test_articles_get_an_author_and_can_be_deleted(): void
    {
        $this->actingAs($this->admin)->post('/admin/content/articles', ['title' => ['en' => 'News'], 'status' => 'draft'])->assertSessionHasNoErrors();

        $article = Article::query()->firstOrFail();
        $this->assertSame($this->admin->id, $article->author_id);

        $this->actingAs($this->admin)->delete("/admin/content/articles/{$article->id}")->assertRedirect('/admin/content/articles');
        $this->assertModelMissing($article);
    }

    public function test_create_form_can_preselect_the_parent(): void
    {
        $story = Story::query()->create(['slug' => 'tale', 'title' => ['en' => 'Tale']]);

        $this->actingAs($this->admin)->get("/admin/content/scenes/create?preset[story_id]={$story->id}&preset[password]=x")->assertInertia(fn (Assert $page) => $page
            ->where('values.story_id', (string) $story->id)
            ->missing('values.password')
        );
    }
}
