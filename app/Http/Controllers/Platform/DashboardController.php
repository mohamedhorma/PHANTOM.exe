<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\MissionResource;
use App\Missions\MissionEngine;
use App\Models\Mission;
use App\Services\Gamification;
use App\Services\Modes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MissionEngine $engine, Gamification $gamification, Modes $modes): Response
    {
        $user = $request->user();
        $missions = $engine->listFor($user);

        $completed = $missions->filter(fn (Mission $m) => $m->getRelation('userProgress')?->isCompleted());
        $available = $missions->reject(fn (Mission $m) => $m->locked || $completed->has($m->getKey()));

        return Inertia::render('dashboard', [
            'stats' => [
                'missions' => $missions->count(),
                'completed' => $completed->count(),
                'available' => $available->count(),
            ],
            'next' => $available->take(3)->map(fn (Mission $m) => (new MissionResource($m))->summary()->resolve())->values(),
            'activity' => $user->missionSubmissions()
                ->with('mission:id,slug,title')
                ->latest('id')
                ->limit(5)
                ->get()
                ->filter(fn ($submission) => $submission->mission !== null)
                ->map(fn ($submission) => [
                    'id' => $submission->id,
                    'mission' => ['slug' => $submission->mission->slug, 'title' => $submission->mission->translate('title')],
                    'passed' => $submission->passed,
                    'score' => $submission->score,
                    'created_at' => $submission->created_at?->toIso8601String(),
                ])
                ->values(),
            'badges' => $modes->enabled('gamification')
                ? $user->badges()->orderByPivot('awarded_at', 'desc')->limit(6)->get()
                    ->map(fn ($badge) => ['slug' => $badge->slug, 'name' => $badge->translate('name'), 'icon' => $badge->icon])
                : [],
            'leaderboard' => $modes->enabled('leaderboard') ? $gamification->leaderboard(5) : [],
        ]);
    }
}
