<?php

namespace App\Story;

use App\Enums\ProgressStatus;
use App\Models\MissionProgress;
use App\Models\Story;
use App\Models\StoryProgress;
use App\Models\StoryScene;
use App\Models\User;
use App\Services\Gamification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Moves a player through a story. The server checks every step: the choice
 * must exist on the current scene, and a scene linked to a mission only
 * opens its choices once that mission is completed.
 */
class StoryEngine
{
    public function __construct(private readonly Gamification $gamification) {}

    /** Current progress, created at the start scene on first visit. */
    public function progressFor(User $user, Story $story): StoryProgress
    {
        $this->ensurePlayable($story);

        return StoryProgress::query()->firstOrCreate(
            ['user_id' => $user->id, 'story_id' => $story->id],
            ['scene_key' => $story->startSceneKey(), 'history' => [$story->startSceneKey()]],
        );
    }

    public function scene(Story $story, string $key): ?StoryScene
    {
        return $story->scenes()->where('key', $key)->first();
    }

    /** Whether the scene's mission gate (if any) is passed. */
    public function isOpen(User $user, StoryScene $scene): bool
    {
        return $scene->mission_id === null || MissionProgress::query()
            ->where(['user_id' => $user->id, 'mission_id' => $scene->mission_id])
            ->where('status', ProgressStatus::Completed)
            ->exists();
    }

    /**
     * Apply a choice made on `$fromScene`. Returns the updated progress and the XP awarded on finishing.
     *
     * @return array{progress: StoryProgress, xp: int}
     */
    public function choose(User $user, Story $story, string $fromScene, string $choiceId): array
    {
        $progress = $this->progressFor($user, $story);

        // Stale tab or double click: the player is no longer on that scene.
        if ($progress->scene_key !== $fromScene) {
            throw new HttpException(409, __('ui.story.outdated'));
        }

        $scene = $this->scene($story, $fromScene);
        $choice = $scene?->choice($choiceId);
        $target = is_string($choice['to'] ?? null) ? $this->scene($story, $choice['to']) : null;

        if (! $scene || $scene->is_ending || ! $choice || ! $target) {
            throw ValidationException::withMessages(['choice' => __('ui.story.invalid_choice')]);
        }

        if (! $this->isOpen($user, $scene)) {
            throw new HttpException(403, __('ui.story.mission_required'));
        }

        return DB::transaction(function () use ($user, $story, $progress, $target) {
            $progress->scene_key = $target->key;
            $progress->history = [...array_slice($progress->history ?? [], -199), $target->key];

            if ($target->is_ending) {
                $progress->completed_at ??= now();
            }

            // Saved first: story badges look at the completed progress.
            $progress->save();

            $xp = 0;
            if ($target->is_ending) {
                $xp = $this->gamification->award($user, $story->xp_reward, $story, 'story_completed');
                $this->gamification->evaluateBadges($user);
            }

            return ['progress' => $progress, 'xp' => $xp];
        });
    }

    /** Back to the start scene. Completion (and XP) is kept. */
    public function restart(User $user, Story $story): StoryProgress
    {
        $progress = $this->progressFor($user, $story);
        $start = $story->startSceneKey();
        $progress->update(['scene_key' => $start, 'history' => [$start]]);

        return $progress;
    }

    private function ensurePlayable(Story $story): void
    {
        if (! $story->isPublished() || $story->startSceneKey() === null) {
            abort(404);
        }
    }
}
