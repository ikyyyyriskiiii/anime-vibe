# Anime Vibe — Aplikasi Laravel + API Publik Gratis (Jikan / MyAnimeList)

Proyek akhir Pemrograman Web Lanjut (K43PWL) — TRPL Politani Samarinda.

Aplikasi koleksi anime pribadi: mencari dan mengimpor data anime dari API publik Jikan (MyAnimeList) ke database sendiri, lalu mengelolanya dengan CRUD, rak, ulasan, progres tontonan, upload gambar, login/role, dan membuka kembali sebagian data sebagai REST API milik sendiri.

---

## 1. Anggota Kelompok dan Peran

> Ganti nama dan NIM sesuai anggota kelompokmu.

| Nama | NIM | Peran |
|------|-----|-------|
| *(nama anggota 1)* | *(NIM)* | Ketua / integrator |
| *(nama anggota 2)* | *(NIM)* | Database |
| *(nama anggota 3)* | *(NIM)* | Integrasi API |
| *(nama anggota 4)* | *(NIM)* | CRUD & validasi |
| *(nama anggota 5)* | *(NIM)* | Keamanan + File & API sendiri |

Pembagian tugas teknis yang dikerjakan di kode:

- **Anggota 1 — Ketua / integrator**: menyiapkan proyek Laravel, layout Blade (`resources/views/layouts/app.blade.php`), navbar partial (`resources/views/layouts/_navbar.blade.php`), routing (`routes/web.php`), dan menggabungkan kode semua anggota.
- **Anggota 2 — Database**: migration (`database/migrations/`), model dan relasi (`app/Models/User.php`, `Anime.php`, `Rak.php`, `Ulasan.php`), seeder data contoh dan akun uji (`database/seeders/DatabaseSeeder.php`), ERD (`docs/erd.png`).
- **Anggota 3 — Integrasi API**: service Guzzle `app/Services/JikanService.php` + cadangan `app/Services/AniListService.php` lewat `AnimeApiService`, halaman pencarian (`resources/views/anime/import.blade.php`, `public/js/anime-import.js`) dan alur simpan API ke database (`AnimeController::cariJikan`, `importJikan`).
- **Anggota 4 — CRUD & validasi**: `AnimeController`, `RakController`, `UlasanController` beserta view `resources/views/anime/`, `rak/`, `ulasan/` — validasi pesan Bahasa Indonesia, `old()`, flash sukses/gagal, konfirmasi hapus, form `_form.blade.php`.
- **Anggota 5 — Keamanan + File & API sendiri** (merangkap dua peran karena kelompok 5 orang):
  - Keamanan: login/register/logout (`app/Http/Controllers/Auth/AuthController.php`), `RoleMiddleware`, role admin/user, Gate di `app/Providers/AppServiceProvider.php`, halaman 403 (`resources/views/errors/403.blade.php`), halaman admin pengguna (`AdminController`, `resources/views/admin/pengguna.blade.php`).
  - File & API sendiri: upload poster anime dan foto ulasan ke disk `public` (`storage:link`, validasi tipe dan ukuran, hapus file lama), endpoint `routes/api.php`, API Resource (`app/Http/Resources/`), `README.md`, dan `docs/`.

---

## 2. API Publik yang Dipakai

- **API utama**: [Jikan v4](https://docs.api.jikan.moe/) — Anime & Manga (sumber data MyAnimeList), gratis, tanpa API key.
- **API cadangan**: [AniList GraphQL](https://docs.anilist.co/) — dipakai otomatis saat Jikan gagal/timeout (pencarian, impor, sinkronisasi).
- **Tautan dokumentasi**: https://docs.api.jikan.moe/ dan https://docs.anilist.co/
- **Contoh endpoint**: `https://api.jikan.moe/v4/anime?q=naruto&limit=5`, `https://graphql.anilist.co`
- **Batas API**: Jikan 3 permintaan/detik dan 60 permintaan/menit, sehingga hasil pencarian di-cache dengan `Cache::remember` selama 10 menit.
- **Konfigurasi** ada di `.env` (`JIKAN_URL`, `JIKAN_TIMEOUT`, `ANILIST_URL`, `ANILIST_TIMEOUT`) dan dibaca lewat `config/services.php`.
- **Penggunaan**: `AnimeApiService` mencoba `JikanService` lebih dulu lalu fallback ke `AniListService` (keduanya Guzzle `Client`), dipanggil dari `AnimeController` untuk pencarian & impor. Tidak ada pemanggilan API publik langsung dari Blade/JavaScript.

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

# 5b. (Opsional) Impor katalog lengkap 14.226 anime + 18 genre dari dump di repo
php artisan anime:import-katalog
# atau langsung lewat MySQL:
# mysql -u root anime_vibe < database/data/anime_katalog.sql

# 6. Buat symbolic link storage publik (untuk upload poster & foto ulasan)
php artisan storage:link

# 7. Jalankan server
php artisan serve
```

Buka `http://127.0.0.1:8000` (atau host Laragon `http://anime-vibe.test`).

Catatan:
- Jika `curl` di Windows mengeluh soal SSL (`cURL error 60`), pastikan `curl.cainfo` dan `openssl.cafile` di `php.ini` menunjuk ke `cacert.pem`.
- Dump katalog (<code>database/data/anime_katalog.sql</code>, ~13 MB) berisi 14.226 baris anime katalog umum (<code>user_id NULL</code>) yang diimpor lewat perintah <code>php artisan anime:import-katalog</code> (atau dump SQL langsung). Baris ini tidak punya pemilik, jadi muncul di daftar Koleksi dan API, tapi tidak bisa diedit/dihapus user biasa (Gate <code>kelola-anime</code>), sedangkan favorit dan progres tetap bisa diisi user. Data user (akun, rak, ulasan) tetap berasal dari seeder.

---

## 4. Akun Uji

| Role | Email | Kata sandi |
|------|-------|-----------|
| admin | `admin@animevibe.test` | `DEMO_PASSWORD` (default `password` di lokal) |
| user | `user@animevibe.test` | `DEMO_PASSWORD` (default `password` di lokal) |

Role `admin` dapat membuka halaman manajemen pengguna (`/admin/pengguna`); role `user` mendapat halaman 403 bila mencoba membuka halaman admin.

---

## 5. Daftar Fitur

- [x] **Struktur MVC, routing, named route** — semua halaman lewat controller, memakai `route()`.
- [x] **Blade layout & partial** — satu layout utama dengan `@yield`, navbar partial `layouts/_navbar.blade.php`, form dipakai ulang lewat `_form.blade.php` (anime & rak).
- [x] **Migration & seeder** — tabel `users`, `rak`, `anime`, `ulasan` (4 tabel, 3+ relasi foreign key); seeder mengisi 4 data anime contoh, rak, dan akun uji tiap role.
- [x] **Model & relasi Eloquent** — `User hasMany Rak/Ulasan`, `Rak hasMany Anime`, `Anime belongsTo User/Rak`, `Anime hasMany Ulasan`, `Ulasan belongsTo Anime/User`; daftar relasi memakai `with()`/`load()` (bebas N+1).
- [x] **CRUD + validasi + flash** — CRUD lengkap untuk minimal 3 entitas: **Anime**, **Rak**, **Ulasan**; validasi pesan Bahasa Indonesia, `old()`, flash sukses/gagal, konfirmasi hapus (`confirm()`).
- [x] **Autentikasi** — register, login, logout; semua halaman olah data terlindungi middleware `auth`.
- [x] **Otorisasi** — 2 role (`admin`, `user`), middleware `role`, Gate `kelola-anime` / `kelola-rak` / `kelola-progres` / `kelola-ulasan`, halaman 403 khusus.
- [x] **File & storage** — upload poster anime dan foto ulasan (validasi tipe `jpg,jpeg,png,webp` dan ukuran maks 2 MB), disimpan di disk `public`; file lama dihapus saat diganti.
- [x] **RESTful API milik sendiri** — endpoint GET daftar + detail di `routes/api.php` dengan API Resource dan status 200/404 yang benar.
- [x] **Konsumsi API publik** — Guzzle di dalam `JikanService` (utama) dan `AniListService` (cadangan) via `AnimeApiService`, URL dari `.env` + `config/services.php`, opsi timeout, `try/catch GuzzleException`, pesan ramah saat API gagal; item bergenre `Hentai`/`Ecchi` disaring.
- [x] **Alur "API ke database"** — cari anime di Jikan lalu simpan ke tabel lokal (impor satuan mengisi form, impor massal dengan centang), lalu diolah (status, progres, favorit, rak, catatan, ulasan).
- [x] **Bonus — Cache** (`Cache::remember` 10 menit pada hasil pencarian Jikan & daftar genre).
- [x] **Bonus — Feature test** (43 test, 151 assertion — `php artisan test`).
- [x] **Bonus — Deploy online** (Railway, lihat bagian 9).

---

## 6. Alamat Endpoint API Milik Sendiri

Semua endpoint mengembalikan JSON dengan API Resource; buka di browser setelah `php artisan serve`.

| Method | Alamat | Keterangan |
|--------|--------|------------|
| GET | `/api/anime` | Daftar anime (paginasi). Filter opsional: `?q=`, `?status=`, `?genre=`, `?per_page=`. |
| GET | `/api/anime/{id}` | Detail satu anime beserta rak & ulasan. Mengembalikan JSON 404 jika tidak ada. |

Contoh uji: `/api/anime` (200), `/api/anime/999999` (404 JSON).

---

## 7. Perintah Artisan Tambahan

| Perintah | Fungsi |
|----------|--------|
| `php artisan test` | Menjalankan feature test. |
| `php artisan anime:import-katalog` | Impor katalog lengkap dari `database/data/anime_katalog.sql` (otomatis dilewati bila katalog sudah ada; tambah `--force` untuk impor ulang). |

---

## 8. Dokumentasi Lain

- ERD: `docs/erd.png`
- Screenshot halaman utama: `docs/screenshots/`
- Laporan: `docs/laporan.pdf`

---

## 9. Deploy Online (Railway)

Aplikasi sudah berjalan di Railway: **https://web-production-0fb21c05.up.railway.app**

Repo berisi `Dockerfile`, `docker/entrypoint.sh`, dan `railway.json` (PHP 8.3 Apache + MySQL, healthcheck `/up`). Setiap `git push` ke branch `main` otomatis memicu build dan deploy lewat deployment trigger GitHub repo ini. Saat container start, `entrypoint.sh` menjalankan migrasi (dengan retry), seeder opsional (`SEED_DEMO=true`), impor katalog anime, `config/route/view:cache`, lalu menjalankan Apache di port `PORT`.

1. Buka https://railway.com → login dengan GitHub → **New Project → Deploy from GitHub repo** → pilih repo ini.
2. Di service web: **Variables** → `APP_KEY` (isi dengan hasil `php artisan key:generate --show` dari lokal; bila kosong container membuat kunci baru setiap restart sehingga sesi login ikut reset), `SEED_DEMO=true` dan `DEMO_PASSWORD=<sandi kuat>` bila ingin akun uji `admin@animevibe.test` / `user@animevibe.test`. Jangan pakai `password` di production.
3. **+ New → Database → MySQL**. Service web otomatis membaca variabel `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` dari service MySQL.
4. **Settings → Networking → Generate Domain** → buka URL publiknya.
5. Tambahkan volume di service web dengan mount path `/var/www/html/storage/app/public` agar upload poster dan foto ulasan tidak hilang saat redeploy (di production sudah terpasang volume `web-volume`, 500 MB).

Deploy manual bila perlu: `railway redeploy --from-source -s web -y` (atau cukup push ke `main`).

Catatan: `Dockerfile` dan `docker/entrypoint.sh` menormalkan Apache ke `mpm_prefork` (menonaktifkan `mpm_event`/`mpm_worker`) agar container tetap bisa start saat volume terpasang. Tanpa volume, file upload (`storage/app/public`) disimpan di disk container dan hilang setiap redeploy.
