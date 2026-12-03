<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Gamification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeaderboardController extends Controller
{
    public function __invoke(Request $request, Gamification $gamification): Response
    {
        $user = $request->user();

        return Inertia::render('leaderboard', [
            'entries' => $gamification->leaderboard(50),
            'me' => ['rank' => $gamification->rank($user), ...$gamification->level($gamification->xp($user))],
        ]);
    }
}
