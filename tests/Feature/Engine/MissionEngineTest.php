<?php

namespace Tests\Feature\Engine;

use App\Enums\ProgressStatus;
use App\Http\Resources\MissionResource;
use App\Missions\Exceptions\MissionUnavailable;
use App\Missions\MissionEngine;
use App\Models\Badge;
use App\Models\Mission;
use App\Models\User;
use App\Services\Gamification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MissionEngineTest extends TestCase
{
    use RefreshDatabase;

    private MissionEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = app(MissionEngine::class);
    }

    public function test_quiz_is_scored_and_awards_xp_once(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->quiz(passPercent: 100)->create(['xp_reward' => 80]);

        $fail = $this->engine->submit($user, $mission, ['answers' => ['q1' => 'b', 'q2' => ['a']]]);
        $this->assertFalse($fail->passed);
        $this->assertSame(50, $fail->score);
        $this->assertSame(0, $fail->xpAwarded);

        // Order of a multi-answer does not matter.
        $pass = $this->engine->submit($user, $mission, ['answers' => ['q1' => 'b', 'q2' => ['c', 'a']]]);
        $this->assertTrue($pass->passed);
        $this->assertSame(100, $pass->score);
        $this->assertSame(80, $pass->xpAwarded);

        $again = $this->engine->submit($user, $mission, ['answers' => ['q1' => 'b', 'q2' => ['a', 'c']]]);
        $this->assertSame('already_completed', $again->feedback['reason']);
        $this->assertSame(0, $again->xpAwarded);

        $progress = $user->missionProgress()->first();
        $this->assertSame(ProgressStatus::Completed, $progress->status);
        $this->assertSame(2, $progress->attempts);
        $this->assertSame(80, (int) $user->xpTransactions()->sum('amount'));
    }

    public function test_puzzle_answer_ignores_case_accents_and_spaces(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->puzzle(['Écran bleu'])->create();

        $this->assertFalse($this->engine->submit($user, $mission, ['answer' => 'ecran vert'])->passed);
        $this->assertTrue($this->engine->submit($user, $mission, ['answer' => '  ECRAN   bleu '])->passed);
    }

    public function test_malformed_submission_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->engine->submit(User::factory()->create(), Mission::factory()->puzzle()->create(), []);
    }

    public function test_locked_until_dependencies_are_completed(): void
    {
        $user = User::factory()->create();
        $first = Mission::factory()->create();
        $second = Mission::factory()->create();
        $second->dependencies()->attach($first);

        $this->assertFalse($this->engine->isUnlocked($user, $second));
        $this->assertTrue($this->engine->listFor($user)->firstWhere('id', $second->id)->locked);

        try {
            $this->engine->submit($user, $second, []);
            $this->fail('Locked mission accepted a submission.');
        } catch (MissionUnavailable $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->engine->submit($user, $first, []);
        $this->assertTrue($this->engine->isUnlocked($user, $second));
    }

    public function test_draft_missions_are_unavailable(): void
    {
        $this->expectException(MissionUnavailable::class);

        $this->engine->submit(User::factory()->create(), Mission::factory()->draft()->create(), []);
    }

    public function test_timed_mission_requires_start_and_respects_the_deadline(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->puzzle(['ok'])->timed(60)->create();

        $notStarted = $this->engine->submit($user, $mission, ['answer' => 'ok']);
        $this->assertSame('time_expired', $notStarted->feedback['reason']);

        $this->engine->start($user, $mission);
        $this->travel(2)->minutes();
        $late = $this->engine->submit($user, $mission, ['answer' => 'ok']);
        $this->assertFalse($late->passed);
        $this->assertSame('time_expired', $late->feedback['reason']);

        $this->engine->start($user, $mission);
        $this->travel(30)->seconds();
        $this->assertTrue($this->engine->submit($user, $mission, ['answer' => 'ok'])->passed);
    }

    public function test_resending_the_same_client_id_is_idempotent(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->puzzle(['ok'])->create(['xp_reward' => 40]);
        $clientId = (string) Str::uuid();

        $first = $this->engine->submit($user, $mission, ['answer' => 'ok'], $clientId);
        $second = $this->engine->submit($user, $mission, ['answer' => 'ok'], $clientId);

        $this->assertFalse($first->duplicate);
        $this->assertTrue($second->duplicate);
        $this->assertTrue($second->passed);
        $this->assertSame(1, $user->missionSubmissions()->count());
        $this->assertSame(40, (int) $user->xpTransactions()->sum('amount'));
    }

    public function test_badges_are_awarded_when_criteria_are_met(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->create(['slug' => 'intro']);
        Badge::factory()->create(['slug' => 'first', 'criteria' => ['type' => 'missions_completed', 'min' => 1]]);
        Badge::factory()->create(['slug' => 'intro-done', 'criteria' => ['type' => 'mission', 'slug' => 'intro']]);
        Badge::factory()->create(['slug' => 'rich', 'criteria' => ['type' => 'xp', 'min' => 1000]]);

        $result = $this->engine->submit($user, $mission, []);

        $this->assertEqualsCanonicalizing(['first', 'intro-done'], $result->badges->pluck('slug')->all());
        $this->assertSame(2, $user->badges()->count());
    }

    public function test_upload_mission_stores_the_file_privately(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $mission = Mission::factory()->create(['type' => 'upload', 'config' => ['types' => ['image']]]);

        $result = $this->engine->submit($user, $mission, ['file' => UploadedFile::fake()->image('proof.png')]);

        $this->assertTrue($result->passed);
        $media = $user->missionSubmissions()->first()->payload['media_id'];
        $this->assertDatabaseHas('media', ['id' => $media, 'disk' => 'local', 'type' => 'image', 'uploaded_by' => $user->id]);
    }

    public function test_player_view_never_contains_answers(): void
    {
        $quiz = Mission::factory()->quiz()->create();
        $puzzle = Mission::factory()->puzzle(['secret answer'])->create();

        $quizJson = json_encode((new MissionResource($quiz))->toArray(Request::create('/')));
        $puzzleJson = json_encode((new MissionResource($puzzle))->toArray(Request::create('/')));

        $this->assertStringNotContainsString('"answer"', $quizJson);
        $this->assertStringContainsString('"multiple":{"q1":false,"q2":true}', $quizJson);
        $this->assertStringNotContainsString('secret answer', $puzzleJson);
        $this->assertStringContainsString('A hint', $puzzleJson);
    }

    public function test_http_submission_returns_json_and_redirects_for_pages(): void
    {
        $user = User::factory()->create();
        $mission = Mission::factory()->puzzle(['ok'])->create(['xp_reward' => 10]);

        // Guests first: actingAs() keeps the user logged in for later requests.
        $this->postJson(route('missions.submit', $mission), [])->assertUnauthorized();

        $this->actingAs($user)
            ->postJson(route('missions.submit', $mission), ['answer' => 'nope'])
            ->assertCreated()
            ->assertJson(['passed' => false, 'xp_awarded' => 0]);

        $this->actingAs($user)
            ->post(route('missions.submit', $mission), ['answer' => 'ok'])
            ->assertRedirect()
            ->assertSessionHas('missionResult.passed', true)
            ->assertSessionHas('success');

        $draft = Mission::factory()->draft()->create();
        $this->actingAs($user)->postJson(route('missions.submit', $draft), [])->assertNotFound();
    }

    public function test_level_is_computed_from_thresholds(): void
    {
        $gamification = app(Gamification::class);

        $this->assertSame(1, $gamification->level(0)['level']);
        $this->assertSame(2, $gamification->level(100)['level']);
        $this->assertSame(0.5, $gamification->level(175)['progress']);
        $this->assertNull($gamification->level(99999)['next_level_xp']);
    }
}
