<?php

use App\Http\Controllers\Api\AnimeApiController;
use Illuminate\Support\Facades\Route;

// REST API milik Anime Vibe sendiri (read-only, publik, tanpa token).
// Berbeda dengan API eksternal Jikan/AniList yang dikonsumsi di sisi server.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/anime', [AnimeApiController::class, 'index'])->name('api.anime.index');
    Route::get('/anime/{anime}', [AnimeApiController::class, 'show'])
        ->whereNumber('anime')
        ->name('api.anime.show');
});
