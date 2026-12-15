<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnimeController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\RakController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnimeController::class, 'home'])->name('home');
Route::get('/dashboard', [AnimeController::class, 'home'])->name('dashboard');

Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->name('login.store');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::get('/anime', [AnimeController::class, 'index'])->name('anime.index');
Route::get('/anime/statistik', [AnimeController::class, 'statistik'])->name('anime.statistik');
Route::get('/anime/saran', [AnimeController::class, 'saran'])->name('anime.saran');
Route::get('/anime/saran/data', [AnimeController::class, 'saranData'])->name('anime.saran-data');
Route::get('/anime/acak', [AnimeController::class, 'acak'])->name('anime.acak');
Route::get('/anime/export', [AnimeController::class, 'export'])->name('anime.export');

Route::middleware('auth')->group(function () {
    Route::get('/anime/create', [AnimeController::class, 'create'])->name('anime.create');
    Route::post('/anime', [AnimeController::class, 'store'])->name('anime.store');
    Route::get('/anime/import', [AnimeController::class, 'importForm'])->name('anime.import');
    Route::get('/anime/cari-jikan', [AnimeController::class, 'cariJikan'])->name('anime.cari-jikan');
    Route::post('/anime/import-jikan', [AnimeController::class, 'importJikan'])->name('anime.import-jikan');
    Route::post('/anime/sync-jikan', [AnimeController::class, 'syncJikan'])->name('anime.sync-jikan');

    Route::get('/anime/{anime}/edit', [AnimeController::class, 'edit'])->name('anime.edit');
    Route::put('/anime/{anime}', [AnimeController::class, 'update'])->name('anime.update');
    Route::delete('/anime/{anime}', [AnimeController::class, 'destroy'])->name('anime.destroy');
    Route::post('/anime/{anime}/favorit', [AnimeController::class, 'toggleFavorit'])->name('anime.favorit');
    Route::patch('/anime/{anime}/progres', [AnimeController::class, 'updateProgres'])->name('anime.progres');

    Route::resource('rak', RakController::class)->except(['show']);
    Route::post('/anime/{anime}/ulasan', [UlasanController::class, 'store'])->name('ulasan.store');
    Route::get('/ulasan/{ulasan}/edit', [UlasanController::class, 'edit'])->name('ulasan.edit');
    Route::put('/ulasan/{ulasan}', [UlasanController::class, 'update'])->name('ulasan.update');
    Route::delete('/ulasan/{ulasan}', [UlasanController::class, 'destroy'])->name('ulasan.destroy');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/pengguna', [AdminController::class, 'pengguna'])->name('admin.pengguna');
        Route::delete('/admin/pengguna/{user}', [AdminController::class, 'hapusPengguna'])->name('admin.pengguna.hapus');
    });
});

Route::get('/anime/{anime}', [AnimeController::class, 'show'])->name('anime.show');
