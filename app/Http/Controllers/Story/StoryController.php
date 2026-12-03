<?php

namespace App\Http\Controllers\Story;

use App\Http\Controllers\Controller;
use App\Http\Resources\MissionResource;
use App\Missions\MissionEngine;
use App\Models\Character;
use App\Models\Story;
use App\Models\StoryProgress;
use App\Models\StoryScene;
use App\Models\User;
use App\Story\StoryEngine;
use App\Support\Localized;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StoryController extends Controller
{
    public function __construct(private readonly StoryEngine $stories) {}

    public function index(Request $request): Response
    {
        $stories = Story::query()->published()->with('cover')->withCount('chapters')->orderBy('sort')->orderBy('id')->get();
        $progress = StoryProgress::query()->where('user_id', $request->user()->id)->get()->keyBy('story_id');

        return Inertia::render('story/index', [
            'stories' => $stories->map(fn (Story $story) => [
                'slug' => $story->slug,
                ...$story->translated(),
                'cover' => $story->cover?->present(),
                'chapters' => $story->chapters_count,
                'xp_reward' => $story->xp_reward,
                'started' => $progress->has($story->id),
                'completed' => $progress->get($story->id)?->completed_at !== null,
            ]),
        ]);
    }

    public function show(Request $request, Story $story, MissionEngine $missions): Response
    {
        $user = $request->user();
        $progress = $this->stories->progressFor($user, $story);
        $scene = $this->stories->scene($story, $progress->scene_key);

        // The scene was removed or renamed after the player reached it.
        if (! $scene) {
            $progress = $this->stories->restart($user, $story);
            $scene = $this->stories->scene($story, $progress->scene_key);
        }

        return Inertia::render('story/show', [
            'story' => [
                'slug' => $story->slug,
                ...$story->translated(),
                'xp_reward' => $story->xp_reward,
                'completed' => $progress->completed_at !== null,
            ],
            'chapters' => $story->chapters->map(fn ($chapter) => ['id' => $chapter->id, 'title' => $chapter->translate('title')]),
            'scene' => $this->presentScene($user, $scene, $missions),
            'step' => count($progress->history ?? []),
        ]);
    }

    public function choose(Request $request, Story $story): RedirectResponse
    {
        $data = $request->validate([
            'scene' => ['required', 'string', 'max:255'],
            'choice' => ['required', 'string', 'max:255'],
        ]);

        $redirect = to_route('story.show', $story);

        try {
            $result = $this->stories->choose($request->user(), $story, $data['scene'], $data['choice']);
        } catch (HttpException $e) {
            // Outdated scene (409) or mission still to complete (403): show the current scene again.
            return $redirect->with('error', $e->getMessage());
        }

        return $result['xp'] > 0 ? $redirect->with('success', __('ui.story.completed_xp', ['xp' => $result['xp']])) : $redirect;
    }

    public function restart(Request $request, Story $story): RedirectResponse
    {
        $this->stories->restart($request->user(), $story);

        return to_route('story.show', $story);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentScene(User $user, StoryScene $scene, MissionEngine $missions): array
    {
        $scene->loadMissing('background', 'mission');

        $speakers = collect($scene->lines ?? [])->pluck('character')->filter()->unique();
        $characters = $speakers->isEmpty() ? collect() : Character::query()->with('avatar')->whereIn('slug', $speakers)->get()->keyBy('slug');

        $mission = $scene->mission && $scene->mission->isPublished()
            ? (new MissionResource($missions->withState($user, $scene->mission)))->summary()->resolve()
            : null;

        return [
            'key' => $scene->key,
            'title' => $scene->translate('title'),
            'chapter_id' => $scene->chapter_id,
            'background' => $scene->background?->present(),
            'transition' => in_array($scene->transition, ['fade', 'slide', 'zoom', 'none'], true) ? $scene->transition : 'fade',
            'lines' => collect($scene->lines ?? [])->map(function (array $line) use ($characters) {
                $character = $characters->get($line['character'] ?? '');

                return [
                    'text' => Localized::text($line['text'] ?? null) ?? '',
                    'character' => $character ? [
                        'slug' => $character->slug,
                        'name' => $character->translate('name'),
                        'color' => $character->color,
                        'avatar' => $character->avatar?->present(),
                    ] : null,
                ];
            })->values(),
            'choices' => $scene->is_ending ? [] : collect($scene->choices ?? [])->map(fn (array $choice) => [
                'id' => (string) ($choice['id'] ?? ''),
                'label' => Localized::text($choice['label'] ?? null),
            ])->filter(fn (array $choice) => $choice['id'] !== '')->values(),
            'is_ending' => $scene->is_ending,
            'open' => $this->stories->isOpen($user, $scene),
            'mission' => $mission,
        ];
    }
}
