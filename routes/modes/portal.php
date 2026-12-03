<?php

use App\Http\Controllers\Portal\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware('mode:portal')->prefix('articles')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::get('{article:slug}', [PortalController::class, 'show'])->name('show');
});
