<?php

use App\Http\Controllers\Story\StoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('mode:story')->prefix('stories')->name('story.')->group(function () {
    Route::get('/', [StoryController::class, 'index'])->name('index');
    Route::get('{story}', [StoryController::class, 'show'])->name('show');
    Route::post('{story}/choices', [StoryController::class, 'choose'])->middleware('throttle:120,1')->name('choose');
    Route::post('{story}/restart', [StoryController::class, 'restart'])->name('restart');
});
