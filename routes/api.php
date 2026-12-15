<?php

use App\Http\Controllers\Api\AnimeApiController;
use App\Http\Controllers\Api\RakApiController;
use Illuminate\Support\Facades\Route;

Route::get('/anime', [AnimeApiController::class, 'index']);
Route::get('/anime/{anime}', [AnimeApiController::class, 'show']);
Route::get('/rak', [RakApiController::class, 'index']);
Route::get('/rak/{rak}', [RakApiController::class, 'show']);
