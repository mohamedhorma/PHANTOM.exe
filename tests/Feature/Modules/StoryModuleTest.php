<?php

namespace Tests\Feature\Modules;

use App\Models\Badge;
use App\Models\Mission;
use App\Models\Story;
use App\Models\StoryProgress;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StoryModuleTest extends TestCase
{
    use RefreshDatabase;

    private Story $story;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->put('modes', ['story' => true]);

        $this->story = Story::query()->create([
            'slug' => 'tale',
            'title' => ['fr' => 'Conte', 'en' => 'Tale'],
            'xp_reward' => 30,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->story->scenes()->createMany([
            ['key' => 'start', 'sort' => 1, 'lines' => [['character' => null, 'text' => ['fr' => 'Il était une fois', 'en' => 'Once upon a time']]],
                'choices' => [['id' => 'left', 'label' => ['fr' => 'Gauche'], 'to' => 'left'], ['id' => 'right', 'label' => ['fr' => 'Droite'], 'to' => 'right'], ['id' => 'broken', 'to' => 'missing']]],
            ['key' => 'left', 'sort' => 2, 'choices' => [['id' => 'go', 'to' => 'end']]],
            ['key' => 'right', 'sort' => 3, 'choices' => [['id' => 'go', 'to' => 'end']]],
            ['key' => 'end', 'sort' => 4, 'is_ending' => true],
        ]);
    }

    private function choose(User $user, string $scene, string $choice)
    {
        return $this->actingAs($user)->post('/stories/tale/choices', ['scene' => $scene, 'choice' => $choice]);
    }

    public function test_story_mode_is_off_by_default(): void
    {
        app(Settings::class)->reset('modes');

        $this->actingAs(User::factory()->create())->get('/stories')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/stories/tale')->assertNotFound();
    }

    public function test_first_visit_starts_at_the_first_scene(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/stories')->assertInertia(fn (Assert $page) => $page
            ->component('story/index')
            ->where('stories.0.title', 'Conte')
            ->where('stories.0.started', false)
        );

        $this->actingAs($user)->get('/stories/tale')->assertInertia(fn (Assert $page) => $page
            ->component('story/show')
            ->where('scene.key', 'start')
            ->where('scene.lines.0.text', 'Il était une fois')
            ->where('scene.choices.0.label', 'Gauche')
            ->where('scene.choices.2.label', null)
            ->where('step', 1)
        );
    }

    public function test_choices_move_the_player_and_endings_award_xp_once(): void
    {
        $user = User::factory()->create();

        $this->choose($user, 'start', 'left')->assertRedirect('/stories/tale');
        $this->choose($user, 'left', 'go')->assertSessionHas('success');

        $progress = $user->hasMany(StoryProgress::class)->first();
        $this->assertSame('end', $progress->scene_key);
        $this->assertSame(['start', 'left', 'end'], $progress->history);
        $this->assertNotNull($progress->completed_at);
        $this->assertSame(30, (int) $user->xpTransactions()->sum('amount'));

        // Replay through the other branch: no second reward, no error.
        $this->actingAs($user)->post('/stories/tale/restart')->assertRedirect();
        $this->choose($user, 'start', 'right');
        $this->choose($user, 'right', 'go')->assertSessionMissing('success');
        $this->assertSame(30, (int) $user->xpTransactions()->sum('amount'));
    }

    public function test_invalid_and_outdated_choices_are_refused(): void
    {
        $user = User::factory()->create();

        $this->choose($user, 'start', 'nope')->assertSessionHasErrors('choice');
        $this->choose($user, 'start', 'broken')->assertSessionHasErrors('choice');

        // A second tab still showing "start" after the player moved on.
        $this->choose($user, 'start', 'left');
        $this->choose($user, 'start', 'right')->assertSessionHas('error');
        $this->actingAs($user)->get('/stories/tale')->assertInertia(fn (Assert $page) => $page->where('scene.key', 'left'));
    }

    public function test_mission_gate_blocks_choices_until_completed(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->create();
        $this->story->scenes()->where('key', 'start')->update(['mission_id' => $mission->id]);

        $this->actingAs($user)->get('/stories/tale')->assertInertia(fn (Assert $page) => $page
            ->where('scene.open', false)
            ->where('scene.mission.slug', $mission->slug)
        );
        $this->choose($user, 'start', 'left')->assertSessionHas('error');

        $this->actingAs($user)->post("/missions/{$mission->slug}/submissions");

        $this->choose($user, 'start', 'left')->assertSessionHasNoErrors()->assertSessionMissing('error');
    }

    public function test_finishing_a_story_can_earn_a_badge(): void
    {
        $user = User::factory()->create();
        Badge::factory()->create(['slug' => 'teller', 'criteria' => ['type' => 'story', 'slug' => 'tale']]);

        $this->choose($user, 'start', 'left');
        $this->assertSame(0, $user->badges()->count());
        $this->choose($user, 'left', 'go');
        $this->assertSame(['teller'], $user->badges()->pluck('slug')->all());
    }

    public function test_drafts_are_hidden(): void
    {
        $this->story->update(['status' => 'draft']);

        $this->actingAs(User::factory()->create())->get('/stories/tale')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/stories')->assertInertia(fn (Assert $page) => $page->has('stories', 0));
    }
}
