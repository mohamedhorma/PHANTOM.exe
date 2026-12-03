<?php

use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\LeaderboardController;
use App\Http\Controllers\Platform\MissionController;
use App\Http\Controllers\Platform\NotificationController;
use App\Http\Controllers\Platform\PageController;
use Illuminate\Support\Facades\Route;

/*
 | Platform mode: dashboard, mission catalogue, leaderboard, content pages.
 | The mission page and content pages stay reachable when the platform
 | mode is off, because the story, map and portal modes link to them.
 */

Route::get('dashboard', DashboardController::class)->name('dashboard');

Route::get('missions', [MissionController::class, 'index'])->middleware('mode:platform')->name('missions.index');
Route::get('missions/{mission}', [MissionController::class, 'show'])->name('missions.show');

Route::get('leaderboard', LeaderboardController::class)->middleware('mode:leaderboard')->name('leaderboard');

Route::get('pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');

Route::post('notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
