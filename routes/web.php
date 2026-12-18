<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnimeController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnimeController::class, 'home'])->name('home');
Route::get('/beranda/season', [AnimeController::class, 'season'])->name('home.season');
Route::get('/sitemap.xml', [HalamanController::class, 'sitemap'])->name('sitemap');

Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::get('/lupa-sandi', [AuthController::class, 'showForgotPassword'])->name('lupa-sandi');
Route::post('/lupa-sandi', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-sandi/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
Route::get('/privasi', [HalamanController::class, 'privasi'])->name('privasi');
Route::get('/ketentuan', [HalamanController::class, 'ketentuan'])->name('ketentuan');

Route::get('/anivibe', [AnimeController::class, 'index'])->name('anime.index');

Route::middleware('auth')->group(function () {
    Route::get('/my-list', [AnimeController::class, 'myList'])->name('my-list');

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    Route::get('/anime/create', [AnimeController::class, 'create'])->name('anime.create');
    Route::post('/anime', [AnimeController::class, 'store'])->name('anime.store');
    Route::get('/anime/cari-jikan', [AnimeController::class, 'cariJikan'])->name('anime.cari-jikan');

    Route::get('/anime/{anime}/edit', [AnimeController::class, 'edit'])->name('anime.edit');
    Route::put('/anime/{anime}', [AnimeController::class, 'update'])->name('anime.update');
    Route::delete('/anime/{anime}', [AnimeController::class, 'destroy'])->name('anime.destroy');
    Route::post('/anime/{anime}/tambah', [AnimeController::class, 'tambahKeDaftar'])->name('anime.tambah');
    Route::delete('/anime/{anime}/daftar', [AnimeController::class, 'hapusDariDaftar'])->name('anime.daftar.hapus');
    Route::post('/anime/{anime}/favorit', [AnimeController::class, 'toggleFavorit'])->name('anime.favorit');
    Route::patch('/anime/{anime}/progres', [AnimeController::class, 'updateProgres'])->name('anime.progres');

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
