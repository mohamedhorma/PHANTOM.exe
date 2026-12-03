<?php

use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TranslationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MissionAttemptController;
use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

// Installable app: manifest, service worker (at the root so it controls every page) and offline fallback.
Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.worker');
Route::get('offline', [PwaController::class, 'offline'])->name('offline');

Route::middleware(['auth'])->group(function () {
    // Presentation modules. Each file only registers routes; a disabled mode answers 404.
    require __DIR__.'/modes/platform.php';
    require __DIR__.'/modes/story.php';
    require __DIR__.'/modes/map.php';
    require __DIR__.'/modes/portal.php';

    // Saved content and pending submissions (both live in the browser, see resources/js/lib/offline).
    Route::inertia('offline/saved', 'offline/index')->middleware('mode:offline')->name('offline.index');

    // Mission API shared by every presentation mode (JSON for sync clients, redirect for Inertia).
    Route::middleware('throttle:60,1')->prefix('missions/{mission}')->name('missions.')->group(function () {
        Route::post('start', [MissionAttemptController::class, 'start'])->name('start');
        Route::post('submissions', [MissionAttemptController::class, 'submit'])->name('submit');
    });

    // Administration. Editors manage content; settings, translations and accounts are for administrators.
    Route::middleware('can:manage-content')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', OverviewController::class)->name('index');

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->middleware('throttle:30,1')->name('media.store');
        Route::put('media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::prefix('content/{resource}')->name('resources.')->controller(ResourceController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::put('{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
        });

        Route::middleware('can:manage-settings')->group(function () {
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings/{group}', [SettingsController::class, 'update'])->name('settings.update');
            Route::delete('settings/{group}', [SettingsController::class, 'reset'])->name('settings.reset');

            Route::get('translations', [TranslationController::class, 'index'])->name('translations.index');
            Route::put('translations', [TranslationController::class, 'update'])->name('translations.update');
        });

        Route::middleware('can:manage-users')->group(function () {
            Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        });
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

// Unknown URLs go through the web middleware (session, language, shared data) before the 404 page.
Route::fallback(fn () => abort(404));
