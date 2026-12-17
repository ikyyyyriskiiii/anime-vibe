# Anime Vibe — Aplikasi Laravel + API Publik Gratis (Jikan / MyAnimeList)

Proyek akhir Pemrograman Web Lanjut (K43PWL) — TRPL Politani Samarinda.

Aplikasi katalog anime ala MyAnimeList: database anime master diisi otomatis dari API publik Jikan (MyAnimeList) dengan cadangan AniList dan cache, setiap user punya daftar pribadi (status tontonan, progres episode, skor, favorit, catatan), dilengkapi CRUD admin, ulasan, upload gambar, login/role, dan REST API milik sendiri.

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
- **Anggota 2 — Database**: migration (`database/migrations/`), model dan relasi (`app/Models/User.php`, `Anime.php`, `UserAnime.php`, `Ulasan.php`), seeder data contoh dan akun uji (`database/seeders/DatabaseSeeder.php`), ERD (`docs/erd.png`).
- **Anggota 3 — Integrasi API**: service Guzzle `app/Services/JikanService.php` + cadangan `app/Services/AniListService.php` lewat `AnimeApiService` (cache `berjalan` 6 jam & `cari` 10 menit), halaman Catalog (`resources/views/anime/index.blade.php`) dengan auto-sync hasil API ke tabel `anime` (`AnimeController::index`, `simpanKatalog`).
- **Anggota 4 — CRUD & validasi**: `AnimeController` (master anime, `tambahKeDaftar`, `hapusDariDaftar`), `UlasanController` beserta view `resources/views/anime/`, `ulasan/` — validasi pesan Bahasa Indonesia, `old()`, flash sukses/gagal, konfirmasi hapus, form `_form.blade.php`, modal Add to List (`anime/_modal-tambah.blade.php`).
- **Anggota 5 — Keamanan + File & API sendiri** (merangkap dua peran karena kelompok 5 orang):
  - Keamanan: login/register/logout (`app/Http/Controllers/Auth/AuthController.php`), `RoleMiddleware`, role admin/user, Gate di `app/Providers/AppServiceProvider.php`, halaman 403 (`resources/views/errors/403.blade.php`), halaman admin pengguna (`AdminController`, `resources/views/admin/pengguna.blade.php`).
  - File & API sendiri: upload poster anime dan foto ulasan ke disk `public` (`storage:link`, validasi tipe dan ukuran, hapus file lama), endpoint `routes/api.php`, API Resource (`app/Http/Resources/`), `README.md`, dan `docs/`.

---

## 2. API Publik yang Dipakai

- **API utama**: [Jikan v4](https://docs.api.jikan.moe/) — Anime & Manga (sumber data MyAnimeList), gratis, tanpa API key.
- **API cadangan**: [AniList GraphQL](https://docs.anilist.co/) — dipakai otomatis saat Jikan gagal/timeout (pencarian & musim berjalan).
- **Tautan dokumentasi**: https://docs.api.jikan.moe/ dan https://docs.anilist.co/
- **Contoh endpoint**: `https://api.jikan.moe/v4/anime?q=naruto&limit=5`, `https://graphql.anilist.co`
- **Batas API**: Jikan 3 permintaan/detik dan 60 permintaan/menit, sehingga hasil pencarian di-cache dengan `Cache::remember` selama 10 menit dan anime musim berjalan di-cache 6 jam.
- **Konfigurasi** ada di `.env` (`JIKAN_URL`, `JIKAN_TIMEOUT`, `ANILIST_URL`, `ANILIST_TIMEOUT`, `AUTO_CATALOG`) dan dibaca lewat `config/services.php`.
- **Penggunaan**: `AnimeApiService` mencoba `JikanService` lebih dulu lalu fallback ke `AniListService` (keduanya Guzzle `Client`), dipanggil dari `AnimeController` (Home & Catalog). Hasil API otomatis di-upsert ke tabel `anime` berdasarkan `mal_id` tanpa langkah impor manual. Tidak ada pemanggilan API publik langsung dari Blade/JavaScript.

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
# Catatan: tanpa langkah ini pun katalog terisi otomatis saat Home/Catalog dibuka
# (butuh internet). Dump berguna untuk demo offline.

# 6. Buat symbolic link storage publik (untuk upload poster & foto ulasan)
php artisan storage:link

# 7. Jalankan server
php artisan serve
```

Buka `http://127.0.0.1:8000` (atau host Laragon `http://anime-vibe.test`).

Catatan:
- Jika `curl` di Windows mengeluh soal SSL (`cURL error 60`), pastikan `curl.cainfo` dan `openssl.cafile` di `php.ini` menunjuk ke `cacert.pem`.
- Dump katalog (<code>database/data/anime_katalog.sql</code>, ~9,8 MB) berisi 14.235 baris anime master (<code>INSERT IGNORE INTO anime (...)</code>, tanpa kolom personal) yang diimpor lewat <code>php artisan anime:import-katalog</code> (atau dump SQL langsung). Tanpa dump, katalog tetap terisi otomatis dari Jikan/AniList saat Home/Catalog dibuka atau dicari (on-demand + cache; atur <code>AUTO_CATALOG=true</code> di <code>.env</code>). Entri katalog hanya bisa diedit/dihapus admin (Gate <code>kelola-anime</code>); data pribadi setiap user (status, progres, skor, favorit, catatan) disimpan di tabel <code>user_anime</code>.

---

## 4. Akun Admin dan Akun Pengguna

| Role | Email | Kata sandi | Untuk siapa |
|------|-------|-----------|-------------|
| admin | `admin@animevibe.test` | env `ADMIN_PASSWORD` (tidak ditulis di repo; di production nilainya ada di Railway Variables) | khusus anggota kelompok |
| user | `user@animevibe.test` | `DEMO_PASSWORD` (default lokal `password`) | demo / tamu |

- Akun admin hanya dibuat seeder dari env `ADMIN_PASSWORD`; kalau kosong, seeder memberi sandi acak yang tidak diketahui. Pendaftaran lewat `/daftar` selalu menghasilkan role `user`, jadi tidak ada cara mendaftar jadi admin dari halaman publik.
- Repo ini **public**: jangan pernah mencommit sandi admin, file `.env` lokal, kredensial database, atau token Railway. Sandi admin production hanya disimpan di Railway Variables.
- Ganti kata sandi admin kapan pun lewat variable `ADMIN_PASSWORD` di Railway lalu redeploy — seeder memakai `updateOrCreate` sehingga akun admin ikut diperbarui.

### Pembagian hak akses

| Fitur | Pengguna biasa (`user`) | Admin (`admin`) |
|-------|--------------------------|-----------------|
| Lihat Home, Catalog, detail anime, API publik | ✅ | ✅ |
| Cari anime di Catalog (otomatis dari API + cache) | ✅ | ✅ |
| Simpan/edit/hapus anime di My List sendiri (`user_anime`) | ✅ (miliknya saja) | ✅ (miliknya saja) |
| Tandai favorit & isi progres episode | ✅ (tersimpan di My List sendiri) | ✅ |
| Tambah/edit/hapus anime master (Catalog) | ❌ 403 | ✅ |
| Tulis/edit/hapus ulasan + foto | ✅ (miliknya saja) | ✅ (semua ulasan) |
| Halaman manajemen pengguna `/admin/pengguna` + hapus pengguna | ❌ 403 | ✅ |
| Menu **Pengguna** di navbar (`/admin/pengguna`) | Tersembunyi | Tampil |
| Tombol Edit/Hapus anime di detail (`@can('kelola-anime')`) | Tersembunyi | Tampil |

Aturan teknisnya: middleware `role:admin` untuk rute `/admin/*`, dan Gate `kelola-anime` (khusus admin, untuk `anime`) serta `kelola-ulasan` (pemilik ulasan atau admin) di `app/Providers/AppServiceProvider.php`. Semua rute selain halaman publik (`/`, `/anime`, `/anime/{anime}`, `/api/*`, `/masuk`, `/daftar`) wajib login (`auth`). Data pribadi tiap user dipisah di tabel `user_anime` (unik per `user_id` + `anime_id`), sehingga tamu tidak pernah melihat bagian "Lanjut menonton / Favorit" milik user.

---

## 5. Daftar Fitur

- [x] **Struktur MVC, routing, named route** — semua halaman lewat controller, memakai `route()`.
- [x] **Blade layout & partial** — satu layout utama dengan `@yield`, navbar partial `layouts/_navbar.blade.php`, form dipakai ulang lewat `_form.blade.php` (anime & ulasan) dan modal Add to List `_modal-tambah.blade.php`.
- [x] **Migration & seeder** — tabel `users`, `anime`, `user_anime`, `ulasan` (4 tabel, 4 relasi foreign key: `user_anime.user_id`, `user_anime.anime_id`, `ulasan.user_id`, `ulasan.anime_id`); seeder mengisi 4 anime master contoh, entri My List untuk akun admin & user demo.
- [x] **Model & relasi Eloquent** — `User hasMany UserAnime/Ulasan`, `Anime hasMany UserAnime/Ulasan`, `UserAnime belongsTo User/Anime`, `Ulasan belongsTo Anime/User`; daftar relasi memakai `with()`/`load()` (bebas N+1).
- [x] **CRUD + validasi + flash** — CRUD lengkap untuk 3 entitas: **Anime master** (admin: create/edit/delete + upload poster), **My List** (`user_anime`: tambah/edit lewat modal Add to List, hapus dengan konfirmasi, validasi status/progres/skor), dan **Ulasan** (tulis/edit/hapus + foto); validasi pesan Bahasa Indonesia, `old()`, flash sukses/gagal.
- [x] **Autentikasi** — register, login, logout; semua halaman olah data (My List, form, modal, ulasan) terlindungi middleware `auth`.
- [x] **Otorisasi** — 2 role (`admin`, `user`), middleware `role`, Gate `kelola-anime` (khusus admin) dan `kelola-ulasan` (pemilik/admin), halaman 403 khusus.
- [x] **File & storage** — upload poster anime dan foto ulasan (validasi tipe `jpg,jpeg,png,webp` dan ukuran maks 2 MB), disimpan di disk `public`; file lama dihapus saat diganti.
- [x] **RESTful API milik sendiri** — endpoint GET daftar + detail di `routes/api.php` dengan API Resource dan status 200/404 yang benar.
- [x] **Konsumsi API publik** — Guzzle di dalam `JikanService` (utama) dan `AniListService` (cadangan) via `AnimeApiService`, URL dari `.env` + `config/services.php`, opsi timeout, `try/catch GuzzleException`, pesan ramah saat API gagal; item bergenre `Hentai`/`Ecchi` disaring.
- [x] **Alur "API ke database"** — saat Home/Catalog dibuka atau dicari, data diambil dari Jikan/AniList lalu otomatis di-upsert ke tabel `anime` master (berdasarkan `mal_id`) dan di-cache; user menekan + pada kartu untuk menyimpannya ke `user_anime` dan mengolahnya (status, progres, skor, favorit, catatan, ulasan).
- [x] **Bonus — Cache** (`Cache::remember`: musim berjalan 6 jam, pencarian 10 menit, daftar genre 10 menit).
- [x] **Bonus — Feature test** (47 test, 171 assertion — `php artisan test`).
- [x] **Bonus — Deploy online** (Railway, lihat bagian 9).

---

## 6. Alamat Endpoint API Milik Sendiri

Semua endpoint mengembalikan JSON dengan API Resource; buka di browser setelah `php artisan serve`.

| Method | Alamat | Keterangan |
|--------|--------|------------|
| GET | `/api/anime` | Daftar anime master (paginasi). Filter opsional: `?q=`, `?genre=`, `?per_page=`. |
| GET | `/api/anime/{id}` | Detail satu anime beserta ulasan. Mengembalikan JSON 404 jika tidak ada. |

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
2. Di service web: **Variables** → `APP_KEY` (isi dengan hasil `php artisan key:generate --show` dari lokal; bila kosong container membuat kunci baru setiap restart sehingga sesi login ikut reset), `SEED_DEMO=true`, `ADMIN_PASSWORD=<sandi admin>` dan `DEMO_PASSWORD=<sandi user demo>` bila ingin akun uji `admin@animevibe.test` / `user@animevibe.test`. Jangan pakai `password` untuk admin di production.
3. **+ New → Database → MySQL**. Service web otomatis membaca variabel `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` dari service MySQL.
4. **Settings → Networking → Generate Domain** → buka URL publiknya.
5. Tambahkan volume di service web dengan mount path `/var/www/html/storage/app/public` agar upload poster dan foto ulasan tidak hilang saat redeploy (di production sudah terpasang volume `web-volume`, 500 MB).

Deploy manual bila perlu: `railway redeploy --from-source -s web -y` (atau cukup push ke `main`).

Catatan: `Dockerfile` dan `docker/entrypoint.sh` menormalkan Apache ke `mpm_prefork` (menonaktifkan `mpm_event`/`mpm_worker`) agar container tetap bisa start saat volume terpasang. Tanpa volume, file upload (`storage/app/public`) disimpan di disk container dan hilang setiap redeploy.

---

## 10. Cara Berbagi Proyek ke Teman Kelompok

Repo GitHub ini **public** — siapa pun yang punya link bisa melihat kode tanpa akun GitHub (`https://github.com/ikyyyyriskiiii/anime-vibe` → **Code → Download ZIP**, atau `git clone https://github.com/ikyyyyriskiiii/anime-vibe.git`). Karena public, **jangan menaruh sandi admin atau rahasia apa pun di repo**.

### 1) Kalau teman ingin ikut mengubah dan push kode

1. Minta teman membuat akun GitHub gratis (`https://github.com/signup`).
2. Buka `https://github.com/ikyyyyriskiiii/anime-vibe/settings/access` → **Add people**.
3. Masukkan **username GitHub** temanmu, pilih izin **Write** (bisa push ke repo) → kirim undangan.
4. Temanmu login ke GitHub lalu menekan **Accept invitation** di email / notifikasi GitHub.

Cukup melihat/men-download kode? Tidak perlu undangan — repo sudah public.

### 2) Teman meng-clone dan menjalankan secara lokal

```bash
git clone https://github.com/ikyyyyriskiiii/anime-vibe.git
cd anime-vibe
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env, lalu:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Untuk login admin di lokal, isi `ADMIN_PASSWORD=` di `.env` dengan sandi pilihanmu sendiri (atau sandi admin production yang dikirim terpisah oleh pemilik proyek) sebelum menjalankan `php artisan migrate --seed`. Jangan menulis sandi admin asli ke file yang di-commit.

### 3) Kalau ada yang ingin ikut push ke GitHub

- **Push ke `main` otomatis men-deploy ke Railway.** Supaya aman, biasakan temanmu push ke branch sendiri lalu buat Pull Request, dan hanya kamu yang merge ke `main`:
  ```bash
  git checkout -b fitur-nama-teman
  # edit kode
  git add .
  git commit -m "fitur: ..."
  git push origin fitur-nama-teman
  ```
- Karena repo sudah public, clone / Download ZIP tidak butuh undangan. Undangan **Write** hanya perlu bila teman ingin ikut push ke repo (dan `main` otomatis deploy ke Railway, jadi pakai branch + PR).

### 4) Kalau teman perlu akses Railway (dashboard / deploy manual)

1. Buka `https://railway.com` → masuk dengan akun pemilik project → pilih workspace/project `anime-vibe`.
2. **Settings → Members** (atau **Invite** di workspace) → undang email Railway temanmu, pilih role **Member**.
3. Beri tahu bahwa **jangan bagikan token Railway, `APP_KEY`, kredensial MySQL, atau `.env`** — cukup pakai fitur invite ini.

### 5) Hal yang jangan ikut dibagikan

- File `.env` lokal, isi **Variables** Railway, password MySQL, dan `APP_KEY`.
- Kalau sandi admin bocor, ganti `ADMIN_PASSWORD` di Railway → redeploy (seeder otomatis memperbarui akun `admin@animevibe.test`).
