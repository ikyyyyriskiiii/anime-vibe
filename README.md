# Anime Vibe — Aplikasi Laravel + API Publik Gratis (Jikan / MyAnimeList)

Proyek akhir Pemrograman Web Lanjut (K43PWL) — TRPL Politani Samarinda.

Aplikasi koleksi anime pribadi: mencari dan mengimpor data anime dari API publik Jikan (MyAnimeList) ke database sendiri, lalu mengelolanya dengan CRUD, rak, ulasan, progres tontonan, upload gambar, login/role, dan membuka kembali sebagian data sebagai REST API milik sendiri.

---

## 1. Anggota Kelompok dan Peran

> Lengkapi nama dan NIM anggota sebelum mengumpulkan.

| Nama | NIM | Peran |
|------|-----|-------|
| *(nama anggota 1)* | *(NIM)* | Ketua / integrator |
| *(nama anggota 2)* | *(NIM)* | Database |
| *(nama anggota 3)* | *(NIM)* | Integrasi API |
| *(nama anggota 4)* | *(NIM)* | CRUD & validasi |
| *(nama anggota 5)* | *(NIM)* | Keamanan (login, role, Gate) |
| *(nama anggota 6)* | *(NIM)* | File & API sendiri |

Pembagian tugas teknis yang dikerjakan di kode:

- **Ketua / integrator**: layout Blade (`resources/views/layouts/app.blade.php`), navbar partial (`layouts/_navbar.blade.php`), routing (`routes/web.php`).
- **Database**: migration (`database/migrations/`), model + relasi (`app/Models/`), seeder (`database/seeders/DatabaseSeeder.php`), ERD (`docs/erd.png`).
- **Integrasi API**: `app/Services/JikanService.php` + cadangan `app/Services/AniListService.php` lewat `AnimeApiService` (Guzzle), alur pencarian & impor (`AnimeController::cariJikan`, `importJikan`), command sinkronisasi (`anime:sync-jikan`, `anime:import-jikan`).
- **CRUD & validasi**: `AnimeController`, `RakController`, `UlasanController` — validasi Bahasa Indonesia, `old()`, flash, konfirmasi hapus.
- **Keamanan**: `AuthController`, `RoleMiddleware`, Gate di `AppServiceProvider`, halaman `resources/views/errors/403.blade.php`.
- **File & API sendiri**: upload poster/ulasan ke disk `public` (`storage:link`), endpoint `routes/api.php` + API Resource (`app/Http/Resources/`), README ini.

---

## 2. API Publik yang Dipakai

- **API utama**: [Jikan v4](https://docs.api.jikan.moe/) — Anime & Manga (sumber data MyAnimeList), gratis, tanpa API key.
- **API cadangan**: [AniList GraphQL](https://docs.anilist.co/) — dipakai otomatis saat Jikan gagal/timeout (pencarian, impor, sinkronisasi).
- **Tautan dokumentasi**: https://docs.api.jikan.moe/ dan https://docs.anilist.co/
- **Contoh endpoint**: `https://api.jikan.moe/v4/anime?q=naruto&limit=5`, `https://graphql.anilist.co`
- **Batas API**: Jikan 3 permintaan/detik dan 60 permintaan/menit, sehingga hasil pencarian di-cache dengan `Cache::remember` selama 10 menit.
- **Konfigurasi** ada di `.env` (`JIKAN_URL`, `JIKAN_TIMEOUT`, `ANILIST_URL`, `ANILIST_TIMEOUT`) dan dibaca lewat `config/services.php`.
- **Penggunaan**: `AnimeApiService` mencoba `JikanService` lebih dulu lalu fallback ke `AniListService` (keduanya Guzzle `Client`), dipanggil dari `AnimeController` untuk pencarian & impor, serta dari command artisan untuk sinkronisasi katalog. Tidak ada pemanggilan API publik langsung dari Blade/JavaScript.

---

## 3. Langkah Instalasi

Prasyarat: PHP 8.2 atau lebih baru (dengan ekstensi `curl`, `intl`, `pdo_mysql`, `mbstring`, `openssl`), Composer, MySQL/MariaDB.

```bash
# 1. Install dependency
composer install

# 2. Salin konfigurasi environment
cp .env.example .env

# 3. Generate application key
php artisan key:generate

# 4. Sesuaikan kredensial database di .env (DB_DATABASE=anime_vibe, dst.)

# 5. Jalankan migration + seeder (membuat tabel dan akun uji)
php artisan migrate --seed

# 6. Buat symbolic link storage publik (untuk upload poster & foto ulasan)
php artisan storage:link

# 7. Jalankan server
php artisan serve
```

Buka `http://127.0.0.1:8000` (atau host Laragon `http://anime-vibe.test`).

Catatan:
- Jika `curl` di Windows mengeluh soal SSL (`cURL error 60`), pastikan `curl.cainfo` dan `openssl.cafile` di `php.ini` menunjuk ke `cacert.pem`.
- `OPENAI_API_KEY` bersifat opsional untuk fitur "Saran Tontonan"; tanpa key, fitur memakai saran heuristik lokal.

---

## 4. Akun Uji

| Role | Email | Kata sandi |
|------|-------|-----------|
| admin | `admin@animevibe.test` | `password` |
| user | `user@animevibe.test` | `password` |

Role `admin` dapat membuka halaman manajemen pengguna (`/admin/pengguna`); role `user` mendapat halaman 403 bila mencoba membuka halaman admin.

---

## 5. Daftar Fitur

- [x] **Struktur MVC, routing, named route** — semua halaman lewat controller, memakai `route()`.
- [x] **Blade layout & partial** — satu layout utama dengan `@yield`, navbar partial `layouts/_navbar.blade.php`, form dipakai ulang lewat `_form.blade.php` (anime & rak).
- [x] **Migration & seeder** — tabel `users`, `rak`, `anime`, `ulasan` (4 tabel, 3+ relasi foreign key); seeder mengisi 4 data anime contoh, rak, dan akun uji tiap role.
- [x] **Model & relasi Eloquent** — `User hasMany Rak/Ulasan`, `Rak hasMany Anime`, `Anime belongsTo User/Rak`, `Anime hasMany Ulasan`, `Ulasan belongsTo Anime/User`; daftar relasi memakai `with()`/`load()` (bebas N+1).
- [x] **CRUD + validasi + flash** — CRUD lengkap untuk minimal 3 entitas: **Anime**, **Rak**, **Ulasan**; validasi pesan Bahasa Indonesia, `old()`, flash sukses/gagal, konfirmasi hapus (`confirm()`).
- [x] **Autentikasi** — register, login, logout; semua halaman olah data terlindungi middleware `auth`.
- [x] **Otorisasi** — 2 role (`admin`, `user`), middleware `role`, Gate `kelola-anime` / `kelola-rak` / `kelola-ulasan`, halaman 403 khusus.
- [x] **File & storage** — upload poster anime dan foto ulasan (validasi tipe `jpg,jpeg,png,webp` dan ukuran maks 2 MB), disimpan di disk `public`; file lama dihapus saat diganti.
- [x] **RESTful API milik sendiri** — endpoint GET daftar + detail di `routes/api.php` dengan API Resource dan status 200/404 yang benar.
- [x] **Konsumsi API publik** — Guzzle di dalam `JikanService` (utama) dan `AniListService` (cadangan) via `AnimeApiService`, URL dari `.env` + `config/services.php`, opsi timeout, `try/catch GuzzleException`, pesan ramah saat API gagal.
- [x] **Alur "API ke database"** — cari anime di Jikan lalu simpan ke tabel lokal (impor satuan mengisi form, impor massal dengan centang), lalu diolah (status, progres, favorit, rak, catatan, ulasan).
- [x] **Bonus — Cache** (`Cache::remember` 10 menit pada hasil pencarian Jikan & daftar genre).
- [x] **Bonus — Feature test** (34 test, 120 assertion — `php artisan test`).
- [ ] **Bonus — Deploy online** (belum).

---

## 6. Alamat Endpoint API Milik Sendiri

Semua endpoint mengembalikan JSON dengan API Resource; buka di browser setelah `php artisan serve`.

| Method | Alamat | Keterangan |
|--------|--------|------------|
| GET | `/api/anime` | Daftar anime (paginasi). Filter opsional: `?q=`, `?status=`, `?genre=`, `?per_page=`. |
| GET | `/api/anime/{id}` | Detail satu anime beserta rak & ulasan. Mengembalikan JSON 404 jika tidak ada. |
| GET | `/api/rak` | Daftar rak beserta jumlah anime. |
| GET | `/api/rak/{id}` | Detail satu rak beserta daftar anime. Mengembalikan JSON 404 jika tidak ada. |

Contoh uji: `/api/anime` (200), `/api/anime/999999` (404 JSON).

---

## 7. Perintah Artisan Tambahan

| Perintah | Fungsi |
|----------|--------|
| `php artisan anime:sync-jikan` | Sinkronisasi anime musim berjalan dari Jikan (cadangan: AniList) — perbarui lama, tambah baru. Jadwal harian 03:00. |
| `php artisan anime:import-jikan --dari=2023 --sampai=2024` | Impor katalog per musim dari Jikan (cadangan: AniList). |
| `php artisan test` | Menjalankan feature test (34 test). |

---

## 8. Dokumentasi Lain

- ERD: `docs/erd.png`
- Screenshot halaman utama: `docs/screenshots/`
- Laporan: `docs/laporan.pdf`
