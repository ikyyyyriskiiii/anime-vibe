<?php

use App\Http\Controllers\Api\AnimeApiController;
use Illuminate\Support\Facades\Route;

Route::get('/anime', [AnimeApiController::class, 'index']);
Route::get('/anime/{anime}', [AnimeApiController::class, 'show']);
