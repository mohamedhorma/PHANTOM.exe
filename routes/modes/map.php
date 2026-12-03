<?php

use App\Http\Controllers\Map\MapController;
use Illuminate\Support\Facades\Route;

Route::middleware('mode:map')->prefix('map')->name('map.')->group(function () {
    Route::get('/', [MapController::class, 'index'])->name('index');
    Route::get('{map}', [MapController::class, 'show'])->name('show');
});
