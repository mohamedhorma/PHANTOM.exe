<?php

namespace App\Http\Controllers\Map;

use App\Http\Controllers\Controller;
use App\Missions\MissionEngine;
use App\Models\MapLocation;
use App\Models\Mission;
use App\Models\WorldMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Exploration view. Locations take their state from the missions linked to
 * them, so the map adds no locking rules of its own.
 */
class MapController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        $maps = WorldMap::query()->published()->with('background')->withCount('locations')->orderBy('sort')->orderBy('id')->get();

        if ($maps->count() === 1) {
            return to_route('map.show', $maps->first());
        }

        return Inertia::render('map/index', [
            'maps' => $maps->map(fn (WorldMap $map) => [
                'slug' => $map->slug,
                ...$map->translated(),
                'background' => $map->background?->present(),
                'locations' => $map->locations_count,
            ]),
        ]);
    }

    public function show(Request $request, WorldMap $map, MissionEngine $engine): Response
    {
        abort_unless($map->isPublished(), 404);

        $missions = $engine->listFor($request->user())->keyBy('id');

        $locations = $map->locations()->get()
            // A location whose mission is not published yet stays hidden.
            ->filter(fn (MapLocation $location) => $location->mission_id === null || $missions->has($location->mission_id))
            ->map(function (MapLocation $location) use ($missions) {
                /** @var Mission|null $mission */
                $mission = $location->mission_id ? $missions->get($location->mission_id) : null;

                return [
                    'slug' => $location->slug,
                    ...$location->translated(),
                    'x' => $location->x,
                    'y' => $location->y,
                    'zone' => $this->zone($location->zone),
                    'icon' => $location->icon,
                    'state' => match (true) {
                        $mission === null => 'info',
                        (bool) $mission->getRelation('userProgress')?->isCompleted() => 'completed',
                        (bool) $mission->locked => 'locked',
                        default => 'available',
                    },
                    'mission' => $mission ? [
                        'slug' => $mission->slug,
                        'title' => $mission->translate('title'),
                        'type' => $mission->type->value,
                        'difficulty' => $mission->difficulty->value,
                        'xp_reward' => $mission->xp_reward,
                    ] : null,
                ];
            })
            ->values();

        $withMission = $locations->where('state', '!=', 'info');

        return Inertia::render('map/show', [
            'map' => [
                'slug' => $map->slug,
                ...$map->translated(),
                'background' => $map->background()->first()?->present(),
                'width' => $map->width,
                'height' => $map->height,
            ],
            'locations' => $locations,
            'progress' => ['completed' => $withMission->where('state', 'completed')->count(), 'total' => $withMission->count()],
        ]);
    }

    /**
     * Keep only well-formed [x, y] points inside the map.
     *
     * @return list<array{0: float, 1: float}>|null
     */
    private function zone(?array $zone): ?array
    {
        $points = collect($zone ?? [])
            ->filter(fn ($point) => is_array($point) && count($point) === 2 && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null))
            ->map(fn (array $point) => [max(0, min(100, (float) $point[0])), max(0, min(100, (float) $point[1]))])
            ->values();

        return $points->count() >= 3 ? $points->all() : null;
    }
}
