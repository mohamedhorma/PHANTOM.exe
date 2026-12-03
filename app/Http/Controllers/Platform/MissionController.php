<?php

namespace App\Http\Controllers\Platform;

use App\Enums\Difficulty;
use App\Enums\MissionType;
use App\Http\Controllers\Controller;
use App\Http\Resources\MissionResource;
use App\Missions\MissionEngine;
use App\Models\Article;
use App\Models\Mission;
use App\Services\ContentRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The mission catalogue and player page. Every mode links here to play a
 * mission, so the player exists once.
 */
class MissionController extends Controller
{
    private const STATUSES = ['available', 'completed', 'locked'];

    public function __construct(private readonly MissionEngine $engine) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(MissionType::class)],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        // Small catalogue (tens of missions): filter the user's list in memory,
        // so lock state and progress use exactly the engine's rules.
        $missions = $this->engine->listFor($request->user());
        $all = $missions;

        $term = Str::lower(Str::ascii($filters['q'] ?? ''));
        $missions = $missions
            ->when($term !== '', fn ($list) => $list->filter(fn (Mission $m) => Str::contains(
                Str::lower(Str::ascii($m->translate('title').' '.$m->translate('description'))), $term
            )))
            ->when($filters['type'] ?? null, fn ($list, $type) => $list->filter(fn (Mission $m) => $m->type->value === $type))
            ->when($filters['difficulty'] ?? null, fn ($list, $level) => $list->filter(fn (Mission $m) => $m->difficulty->value === $level))
            ->when($filters['status'] ?? null, fn ($list, $status) => $list->filter(fn (Mission $m) => $this->status($m) === $status));

        return Inertia::render('missions/index', [
            'missions' => $missions->map(fn (Mission $m) => (new MissionResource($m))->summary()->resolve())->values(),
            'filters' => (object) array_filter($filters),
            'types' => $all->map(fn (Mission $m) => $m->type->value)->unique()->values(),
            'counts' => collect(self::STATUSES)->mapWithKeys(fn (string $s) => [$s => $all->filter(fn (Mission $m) => $this->status($m) === $s)->count()]),
        ]);
    }

    public function show(Request $request, Mission $mission, ContentRenderer $renderer): Response
    {
        abort_unless($mission->isPublished(), 404);

        $user = $request->user();
        $this->engine->withState($user, $mission);

        $done = $user->missionProgress()->where('status', 'completed')->pluck('mission_id');

        return Inertia::render('missions/show', [
            'mission' => (new MissionResource($mission))->resolve(),
            'requirements' => $mission->dependencies()->get()->map(fn (Mission $dependency) => [
                'slug' => $dependency->slug,
                'title' => $dependency->translate('title'),
                'completed' => $done->contains($dependency->id),
            ]),
            'article' => fn () => $this->linkedArticle($mission, $renderer),
        ]);
    }

    /**
     * Reading missions may point at an article (config.article = slug).
     *
     * @return array{slug: string, title: string|null, blocks: list<array<string, mixed>>}|null
     */
    private function linkedArticle(Mission $mission, ContentRenderer $renderer): ?array
    {
        $slug = $mission->setting('article');
        $article = is_string($slug) ? Article::query()->published()->where('slug', $slug)->with('blocks')->first() : null;

        return $article ? ['slug' => $article->slug, 'title' => $article->translate('title'), 'blocks' => $renderer->blocks($article->blocks)] : null;
    }

    private function status(Mission $mission): string
    {
        return match (true) {
            (bool) $mission->getRelation('userProgress')?->isCompleted() => 'completed',
            (bool) $mission->locked => 'locked',
            default => 'available',
        };
    }
}
