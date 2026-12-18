# Anime Vibe

Proyek akhir Pemrograman Web Lanjut (K43PWL) — TRPL Politani Samarinda.

Aplikasi web katalog anime ala MyAnimeList: database anime master diisi otomatis dari API publik
Jikan (MyAnimeList) dengan cadangan AniList + cache, setiap user punya daftar pribadi (status
tontonan, progres episode, skor, favorit, catatan), dilengkapi CRUD admin, ulasan, upload gambar,
login/role, dan REST API milik sendiri.

Aplikasi online: https://anivibe.up.railway.app

Panduan lengkap deploy: `docs/DEPLOY_RAILWAY.md`.

---

## 1. Anggota Kelompok dan Peran

| Nama | NIM | Peran (modul) |
|------|-----|---------------|
| Juli | *(isi NIM Juli)* | Ketua / Integrator + UI/UX Designer |
| Nisa | H253600465 | CRUD & Validasi |
| Muhamad Riski Wagiman | H253600459 | Database + Integrasi API |
| *Nabiel sahri* | *H253600451* | Keamanan |
| Aril | H253600455 | File & API Sendiri |

Pembagian tugas teknis di kode:

- **Juli — Ketua / Integrator + UI/UX Designer**: koordinasi tim, review & approve PR, menyiapkan laptop
  demo, desain tampilan (Figma AniVibe, token & komponen di `public/css/app.css`, `docs/DESIGN.md`), serta
  memastikan layout Blade (`resources/views/layouts/app.blade.php`, `_navbar.blade.php`) dan penggabungan
  kode semua anggota berjalan.
- **Anggota 2 — CRUD & Validasi**: form & interaksi CRUD — form master anime
  (`resources/views/anime/_form.blade.php`, `create.blade.php`, `edit.blade.php`), form/edit ulasan
  (`resources/views/ulasan/`), modal Add to List (`anime/_modal-tambah.blade.php`), tombol hapus +
  konfirmasi, `old()`, pesan validasi Bahasa Indonesia, flash/toast (`layouts/_toast.blade.php`,
  `public/js/toast.js`), halaman error (`resources/views/errors/`), layout/partial/JS/CSS (`public/js/`,
  `public/css/app.css`).
- **Anggota 3 — Muhamad Riski Wagiman (H253600459) — Database + Integrasi API** (dua peran karena kelompok 5 orang):
  - Database: migration (`database/migrations/`), model & relasi (`app/Models/User.php`, `Anime.php`,
    `UserAnime.php`, `Ulasan.php`), seeder data contoh & akun uji (`database/seeders/DatabaseSeeder.php`),
    ERD (`docs/erd.png`).
  - Integrasi API: service Guzzle `app/Services/JikanService.php` + cadangan `app/Services/AniListService.php`
    lewat `AnimeApiService` (cache musim berjalan 6 jam, pencarian 10 menit, detail 6 jam), auto-sync hasil
    API ke tabel `anime` (`AnimeController::index`, `home`, `simpanKatalog`), switch `ANILIST_FALLBACK`.
- **Anggota 4 — Keamanan**: login/register/logout (`app/Http/Controllers/Auth/AuthController.php`),
  `RoleMiddleware`, role admin/user, Gate `kelola-anime` & `kelola-ulasan` di
  `app/Providers/AppServiceProvider.php`, halaman 403 (`resources/views/errors/403.blade.php`), halaman admin
  pengguna (`AdminController`, `resources/views/admin/pengguna.blade.php`), aturan validasi backend CRUD.
- **Anggota 5 — File & API Sendiri**: upload poster anime dan foto ulasan ke disk `public`
  (`app/Support/BerkasPublik.php`, `storage:link`, validasi tipe/ukuran/kosong, nama hash acak, hapus
  file lama hanya setelah file baru tersimpan dan hanya file milik aplikasi), endpoint `routes/api.php`
  (throttle 60/menit), API Resource (`app/Http/Resources/`), `README.md`, `docs/API.md`,
  `docs/DEPLOY_RAILWAY.md`, feature test (`tests/Feature/UploadBerkasTest.php`, `ApiTest.php`,
  `tests/Unit/BerkasPublikTest.php`), CI GitHub Actions (`.github/workflows/ci.yml`), persiapan deploy
  Railway.

---

## 2. API Publik yang Dipakai

- **API utama**: [Jikan v4](https://docs.api.jikan.moe/) — Anime & Manga (sumber data MyAnimeList), gratis,
  tanpa API key.
- **API cadangan**: [AniList GraphQL](https://docs.anilist.co/) — dipanggil otomatis saat Jikan
  gagal/timeout (bisa dimatikan dengan `ANILIST_FALLBACK=false`).
- **Tautan dokumentasi**: https://docs.api.jikan.moe/ dan https://docs.anilist.co/
- **Contoh endpoint**: `https://api.jikan.moe/v4/anime?q=naruto&limit=5` dan `https://graphql.anilist.co`
- **Batas API**: Jikan 3 permintaan/detik dan 60 permintaan/menit, sehingga hasil pencarian di-cache
  (`Cache::remember`) 10 menit dan anime musim berjalan 6 jam.
- **Konfigurasi** ada di `.env` (`JIKAN_URL`, `JIKAN_TIMEOUT`, `ANILIST_URL`, `ANILIST_TIMEOUT`,
  `ANILIST_FALLBACK`, `AUTO_CATALOG`) dan dibaca lewat `config/services.php`.
- **Penggunaan**: `AnimeApiService` memanggil `JikanService` lebih dulu lalu fallback ke `AniListService`
  (keduanya Guzzle `Client` dengan timeout dan `try/catch GuzzleException`), dipanggil dari `AnimeController`
  (Home, Catalog, detail). Hasil API otomatis di-upsert ke tabel `anime` berdasarkan `mal_id` tanpa impor
  manual. Tidak ada pemanggilan API publik langsung dari Blade/JavaScript.

---

## 3. Langkah Instalasi

Prasyarat: PHP 8.2 atau lebih baru* (ekstensi `curl`, `intl`, `pdo_mysql`, `mbstring`, `openssl`, dan
`pdo_sqlite` + `sqlite3` untuk menjalankan test), Composer, MySQL/MariaDB. Aset CSS/JS sudah tersedia
di `public/` sehingga tidak wajib menjalankan `npm install`/`npm run build`.

\* `composer.json` mengunci `config.platform.php = 8.3.0`; gunakan PHP 8.3 (sama dengan image Docker).

```bash
# 1. Install dependency
composer install

# 2. Salin konfigurasi environment
cp .env.example .env

# 3. Generate application key
php artisan key:generate

# 4. Sesuaikan kredensial database di .env (DB_DATABASE=anime_vibe, dst.)
#    Isi juga ADMIN_PASSWORD dan DEMO_PASSWORD untuk akun uji (lihat bagian 4)

# 5. Jalankan migration + seeder (membuat tabel dan akun uji)
php artisan migrate --seed

# 6. Buat symbolic link storage publik (untuk upload poster & foto ulasan)
php artisan storage:link

# 7. Jalankan server
php artisan serve

# 8. Jalankan test (SQLite in-memory + Storage::fake, tidak menyentuh DB/storage asli)
php artisan test
```

Buka `http://127.0.0.1:8000`.

Opsional:

```bash
# Impor katalog 14.224 baris dump (+ genre & metadata) ke database, berguna untuk demo offline
php artisan anime:import-katalog
# atau lewat MySQL:
# mysql -u root anime_vibe < database/data/anime_katalog.sql
# Catatan: tanpa langkah ini pun katalog terisi otomatis dari Jikan/AniList saat Home/Catalog dibuka
# (butuh internet, AUTO_CATALOG=true).

# Opsional: lengkapi metadata kosong (mal_id, tipe, status_tayang, musim, studio, trailer) lewat AniList
php artisan anime:perkaya --limit=1000

# Jalankan feature test
php artisan test
```

Catatan instalasi:

- Jika `curl` di Windows mengeluh soal SSL (`cURL error 60`), pastikan `curl.cainfo` dan `openssl.cafile`
  di `php.ini` menunjuk ke `cacert.pem`.
- Dump katalog (`database/data/anime_katalog.sql`, ~10,9 MB, 14.224 baris termasuk kolom metadata) berisi baris anime master saja (tanpa kolom
  personal) dan diimpor lewat `php artisan anime:import-katalog` (atau dump SQL langsung, tambah `--force`
  untuk impor ulang). Data pribadi setiap user (status, progres, skor, favorit, catatan) disimpan di tabel
  `user_anime`; entri katalog hanya bisa diedit/dihapus admin (Gate `kelola-anime`).
- Masalah umum, catatan operasional tim, dan troubleshooting ada di `docs/CATATAN_TIM.md`.

### 3.1 Upload file (poster anime & foto ulasan) — bagian E-1

| Aspek | Implementasi |
|---|---|
| Disk | `public` (`storage/app/public`), diakses lewat symlink `public/storage` -> `storage/app/public` (`php artisan storage:link`). |
| Tanpa symlink | URL `/storage/...` 404 walau file ada. Jalankan `php artisan storage:link` (Windows butuh Git Bash/admin bila symlink gagal; alternatif: `mklink /J public\storage storage\app\public` di Command Prompt admin). |
| Poster anime | Field form `poster_file`; disimpan di `posters/`; DB `anime.poster_url` berisi **URL absolut** `asset('storage/posters/<hash>.<ext>')`. |
| Foto ulasan | Field form `foto_hasil`; disimpan di `ulasan/`; DB `ulasan.foto_hasil` berisi **path relatif** `ulasan/<hash>.<ext>`; API Resource mengubahnya menjadi `foto_hasil_url`. |
| Format diterima | `jpg`, `jpeg`, `png`, `webp` (divalidasi aturan `file` + `image` + `mimes`, bukan sekadar ekstensi). |
| Ukuran maksimum | 2 MB (`max:2048` KB); file 0 byte ditolak. |
| Nama file | Hash acak 40 karakter dari `store()`; nama asli dari pengguna tidak dipakai sebagai path. |
| Binary di DB | Tidak ada; hanya path/URL. |
| Ganti file | File baru disimpan dulu, model di-update, **baru** file lama dihapus. Jika update gagal, file lama tetap utuh. |
| Hapus file | Hanya file di folder `posters/`/`ulasan/` yang URL/ path-nya milik storage aplikasi. URL remote (host lain, mis. `https://cdn.example.com/...`) tidak pernah dihapus. Logika terpusat di `app/Support/BerkasPublik.php`. |
| Schema | Tidak perlu migrasi baru; kolom `anime.poster_url` dan `ulasan.foto_hasil` sudah ada. |
| Hak akses | Poster: hanya admin (`Gate kelola-anime`, termasuk `create`/`store`). Foto ulasan: user login (pemilik ulasan atau admin untuk edit/hapus). |
| Layanan eksternal | Tidak ada upload ke layanan pihak ketiga; file hanya di disk `public` server aplikasi. |

Uji cepat setelah setup:

```bash
php artisan storage:link
ls -l public/storage          # harus menunjuk storage/app/public
```

---

## 4. Akun Uji

| Role | Email | Kata sandi |
|------|-------|-----------|
| admin | `admin@animevibe.test` | diatur lewat env `ADMIN_PASSWORD` saat `php artisan migrate --seed` (tidak ditulis di repo) |
| user | `user@animevibe.test` | diatur lewat env `DEMO_PASSWORD` (default lokal: `password`) |

- Akun admin dibuat seeder dari `ADMIN_PASSWORD`; kalau kosong, seeder memberi sandi acak yang tidak
  diketahui. Untuk laptop demo, isi `ADMIN_PASSWORD` dan `DEMO_PASSWORD` di `.env` lokal sebelum
  `php artisan migrate --seed`, lalu catat sandinya di luar repo untuk dipakai saat presentasi.
- Pendaftaran lewat `/daftar` selalu menghasilkan role `user`, jadi tidak ada cara mendaftar jadi admin
  dari halaman publik. Info akun & rahasia production ada di `docs/CATATAN_TIM.md`.

### Pembagian hak akses

| Fitur | Pengguna biasa (`user`) | Admin (`admin`) |
|-------|--------------------------|-----------------|
| Lihat Home, Catalog, detail anime, API publik | Ya | Ya |
| Cari anime di Catalog (otomatis dari API + cache) | Ya | Ya |
| Simpan/edit/hapus anime di My List sendiri (`user_anime`) | Ya (miliknya saja) | Ya (miliknya saja) |
| Tandai favorit & isi progres episode | Ya (tersimpan di My List sendiri) | Ya |
| Tambah/edit/hapus anime master (Catalog) | Tidak (403) | Ya |
| Tulis/edit/hapus ulasan + foto | Ya (miliknya saja) | Ya (semua ulasan) |
| Halaman manajemen pengguna `/admin/pengguna` + hapus pengguna | Tidak (403) | Ya |
| Menu **Pengguna** di navbar (`/admin/pengguna`) | Tersembunyi | Tampil |
| Tombol Edit/Hapus anime di detail (`@can('kelola-anime')`) | Tersembunyi | Tampil |

Aturan teknisnya: middleware `role:admin` untuk rute `/admin/*`, Gate `kelola-anime` (khusus admin, untuk
`anime`) serta `kelola-ulasan` (pemilik ulasan atau admin) di `app/Providers/AppServiceProvider.php`. Semua
rute selain halaman publik (`/`, `/anivibe`, `/anime/{anime}`, `/api/*`, `/masuk`, `/daftar`) wajib login
(`auth`). Data pribadi tiap user dipisah di tabel `user_anime` (unik per `user_id` + `anime_id`), sehingga
tamu tidak pernah melihat bagian "Lanjut menonton / Favorit" milik user.

---

## 5. Daftar Fitur

- [x] **Struktur MVC, routing, named route** — semua halaman lewat controller, memakai `route()`.
- [x] **Blade layout & partial** — satu layout utama dengan `@yield`, navbar partial
  `layouts/_navbar.blade.php`, footer, toast, form dipakai ulang lewat `_form.blade.php` (anime & ulasan),
  kartu `anime/_card.blade.php`, modal Add to List `_modal-tambah.blade.php`.
- [x] **Migration & seeder** — tabel `users`, `anime`, `user_anime`, `ulasan` (4 tabel, 4 foreign key:
  `user_anime.user_id`, `user_anime.anime_id`, `ulasan.user_id`, `ulasan.anime_id`); seeder mengisi 4 anime
  master contoh, entri My List untuk akun admin & user demo.
- [x] **Model & relasi Eloquent** — `User hasMany UserAnime/Ulasan`, `Anime hasMany UserAnime/Ulasan`,
  `UserAnime belongsTo User/Anime`, `Ulasan belongsTo Anime/User`; daftar relasi memakai `with()`/`load()`
  (bebas N+1).
- [x] **CRUD + validasi + flash** — CRUD lengkap untuk 3 entitas: **Anime master** (admin: create/edit/delete
  + upload poster), **My List** (`user_anime`: tambah/edit lewat modal Add to List, hapus dengan konfirmasi,
  validasi status/progres/skor), dan **Ulasan** (tulis/edit/hapus + foto); validasi pesan Bahasa Indonesia,
  `old()`, flash sukses/gagal.
- [x] **Autentikasi** — register, login, logout; semua halaman olah data (My List, form, modal, ulasan)
  terlindungi middleware `auth`.
- [x] **Otorisasi** — 2 role (`admin`, `user`), middleware `role`, Gate `kelola-anime` (khusus admin) dan
  `kelola-ulasan` (pemilik/admin), halaman 403 khusus.
- [x] **File & storage** — upload poster anime (`posters/`) dan foto ulasan (`ulasan/`) ke disk `public`;
  validasi `file`+`image`+`mimes:jpg,jpeg,png,webp` dan ukuran maks 2 MB, file 0 byte ditolak; nama file
  hash acak; ganti file menyimpan file baru dulu lalu menghapus file lama; URL remote tidak ikut dihapus
  (`app/Support/BerkasPublik.php`). Detail: bagian 3.1.
- [x] **RESTful API milik sendiri** — endpoint GET daftar + detail di `routes/api.php` (throttle 60/menit
  per IP), `AnimeResource`/`UlasanResource`, status 200/404/429 JSON. Detail: bagian 6 dan `docs/API.md`.
- [x] **Konsumsi API publik** — Guzzle di `JikanService` (utama) dan `AniListService` (cadangan) via
  `AnimeApiService`, URL dari `.env` + `config/services.php`, opsi timeout, `try/catch GuzzleException`,
  pesan ramah saat API gagal; item bergenre `Hentai`/`Ecchi` disaring.
- [x] **Alur "API ke database"** — saat Home/Catalog dibuka atau dicari, data diambil dari Jikan/AniList lalu
  otomatis di-upsert ke tabel `anime` master (berdasarkan `mal_id`) dan di-cache; user menekan + pada kartu
  untuk menyimpannya ke `user_anime` dan mengolahnya (status, progres, skor, favorit, catatan, ulasan).
- [x] **Bonus — Cache** — `Cache::remember`: musim berjalan 6 jam, pencarian 10 menit, detail tambahan
  (karakter + episode) 6 jam, genre 10 menit.
- [x] **Bonus — Feature test** — 109 test, 647 assertion, lulus semua (`php artisan test`), termasuk test
  bagian E (upload, kontrak API, helper storage). Detail: bagian 7.
- [x] **Bonus — CI** — GitHub Actions `.github/workflows/ci.yml` (job `tests` + `lint` Pint file bagian E).
- [x] **Bonus — Deploy online** — Railway: https://anivibe.up.railway.app (langkah deploy di
  `docs/DEPLOY_RAILWAY.md`).

---

## 6. REST API Milik Sendiri

API ini milik aplikasi (read-only, publik, tanpa token) dan berbeda dari API eksternal Jikan/AniList
yang dipanggil di sisi server. Semua respons memakai API Resource. Dokumentasi lengkap (contoh JSON
sukses/kosong/404/429, tabel field, contoh curl): **`docs/API.md`**.

| Method | URL | Auth | Parameter | Response | Status |
|---|---|---|---|---|---|
| GET | `/api/anime` | Tidak ada (publik) | Query: `q` (cari judul/judul_alternatif), `genre` (LIKE), `tipe` (TV/Movie/OVA/ONA/Special/Music), `tahun` (mis. 2023), `status_tayang` (Airing/Finished/Upcoming), `per_page` (1-100, default 20; non-angka -> 20), `page` (default 1) | `{data: [AnimeResource], links: {...}, meta: {...}}`; item daftar **tanpa** `ulasan` | 200, 429 (60 req/menit/IP) |
| GET | `/api/anime/{anime}` | Tidak ada (publik) | Path: `anime` = id numerik | `{data: AnimeResource + ulasan: [UlasanResource]}` | 200, 404, 429 |

- `AnimeResource`: `id, mal_id, judul, judul_alternatif, tahun, tipe, status_tayang, musim, studio,
  genre, genre_list, skor, episode, sinopsis, poster_url, trailer_youtube_id, created_at`, plus
  `ulasan[]` khusus detail.
- `UlasanResource`: `id, rating, tanggal_tonton, komentar, foto_hasil_url, pengguna` (nama), `created_at`.
- Tidak ada field sensitif yang diekspos (`password`, `remember_token`, `email`, `user_id` tidak ada).
- 404 detail: `{"message":"Anime tidak ditemukan."}`. 429: `{"message":"Too Many Requests"}` + header
  `Retry-After`.

```bash
# daftar + filter
curl -s "http://127.0.0.1:8000/api/anime?q=frieren&genre=Adventure&per_page=5"
curl -s "http://127.0.0.1:8000/api/anime?tipe=TV&tahun=2023&per_page=1"

# detail
curl -s http://127.0.0.1:8000/api/anime/1

# 404 JSON
curl -s -i http://127.0.0.1:8000/api/anime/999999
```

Contoh response `GET /api/anime?tipe=TV&tahun=2023&per_page=1`:

```json
{
  "data": [
    {
      "id": 16,
      "mal_id": 52991,
      "judul": "Sousou no Frieren",
      "judul_alternatif": "Frieren: Beyond Journey's End",
      "tahun": 2023,
      "tipe": "TV",
      "status_tayang": "Finished",
      "musim": "fall",
      "studio": "Toho",
      "genre": "Adventure, Drama, Fantasy",
      "genre_list": ["Adventure", "Drama", "Fantasy"],
      "skor": 9.2,
      "episode": 28,
      "sinopsis": "Penyihir elf Frieren ...",
      "poster_url": "https://s4.anilist.co/...",
      "trailer_youtube_id": "tR8YH0G67Rk",
      "created_at": "2026-12-15T00:00:00.000000Z"
    }
  ],
  "links": { "...": "..." },
  "meta": { "...": "..." }
}
```

Contoh respons lengkap (daftar/detail/404/429) ada di `docs/API.md` — disalin dari respons nyata
`php artisan serve` (SQLite scratch), bukan karangan.

---

## 7. Pengujian & CI

### 7.1 Menjalankan test lokal

```bash
php artisan test
# file bagian E saja:
php artisan test tests/Feature/ApiTest.php tests/Feature/UploadBerkasTest.php tests/Unit/BerkasPublikTest.php
```

- `phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`,
  `SESSION_DRIVER=array`, `AUTO_CATALOG=false`, `ANILIST_FALLBACK=true`, `FILESYSTEM_DISK=local`.
  Test memakai `RefreshDatabase` + `Storage::fake('public')`, jadi tidak menulis ke DB MySQL lokal
  maupun ke `storage/app/public` asli; tidak ada panggilan internet.
- Test bagian E:
  - `tests/Feature/UploadBerkasTest.php` (11 test): upload poster sukses (nama hash, disk, URL), WebP,
    terlalu besar, file kosong, tipe salah, ganti poster (file lama terhapus), URL remote tidak
    dihapus, hapus anime dengan URL remote, tamu/user biasa tidak bisa upload, ganti & hapus foto
    ulasan.
  - `tests/Feature/ApiTest.php` (12 test): index/show 200, 404 (id tidak ada & bukan angka), filter
    `q`/`genre`, hasil kosong, pagination meta/links, clamp `per_page`, index tanpa `ulasan`/tanpa
    field sensitif, detail dengan ulasan + `foto_hasil_url`, rate limit 60/menit -> 429.
  - `tests/Unit/BerkasPublikTest.php` (3 test): parsing URL storage aplikasi, penolakan host remote/
    folder lain/path traversal.
- Status terakhir: **109 test, 647 assertion, semua lulus** (`php artisan test`, exit 0).

### 7.2 CI GitHub Actions

Workflow: `.github/workflows/ci.yml` (`name: CI`), pemicu `push` ke `main`, semua `pull_request`, dan
`workflow_dispatch`.

| Job | Isi |
|---|---|
| `tests` | Ubuntu, PHP 8.3 (`shivammathur/setup-php`), ekstensi `mbstring, intl, pdo_sqlite, sqlite3, curl, gd, bcmath, fileinfo, xml, openssl`; `composer install`; `php artisan test`. |
| `lint` | Ubuntu, PHP 8.3; `vendor/bin/pint --test` untuk file bagian E (`app/Http/Controllers/Api`, `app/Http/Resources`, `app/Support`, `routes/api.php`, `tests/Feature/ApiTest.php`, `tests/Feature/UploadBerkasTest.php`, `tests/Unit/BerkasPublikTest.php`). File anggota lain belum bersih total di Pint sehingga tidak ikut dijob ini. |

Tidak ada secret, `.env`, token, atau kredensial di YAML; test memakai environment dari `phpunit.xml`.
Workflow ini **tidak** melakukan deploy otomatis ke Railway.

---

## 8. Deploy Railway

Repo sudah deployment-ready: `Dockerfile` (PHP 8.3 Apache, document root `public`, port dari `$PORT`),
`docker/entrypoint.sh`, `railway.json` (healthcheck `/up`). Panduan lengkap langkah dashboard,
variables, volume, migrasi manual, verifikasi URL, dan troubleshooting: **`docs/DEPLOY_RAILWAY.md`**.

Ringkasan:

- Variables yang disetel di Railway (jangan di repo): `APP_KEY` (wajib, container berhenti bila
  kosong), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, `FILESYSTEM_DISK=public`;
  kredensial DB dari service MySQL Railway (`MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD`
  dipetakan entrypoint ke `DB_*`) atau isi `DB_*` eksplisit. Opsional: `LOG_LEVEL`, `CACHE_STORE`,
  `SESSION_DRIVER`, `QUEUE_CONNECTION`, `AUTO_CATALOG`, `ANILIST_FALLBACK`, `JIKAN_*`, `ANILIST_*`.
- Volume persistent: mount `/var/www/html/storage/app/public` (agar poster/foto tidak hilang saat redeploy).
- Entrypoint saat start: `migrate --force` (retry 10x, non-destruktif), `storage:link --force`,
  `config:cache`, `route:cache`, `view:cache`, chown storage, Apache di `$PORT`. **Tidak** ada
  `migrate:fresh`/`db:wipe`, seeder demo otomatis, impor katalog otomatis, atau generate `APP_KEY`.
- Seeder (`php artisan db:seed --force`) dan impor katalog dijalankan manual bila perlu; risikonya
  dijelaskan di `docs/DEPLOY_RAILWAY.md` bagian 5. Agent tidak menjalankan deploy publik tanpa izin.

---

## 9. Troubleshooting Dasar

| Masalah | Penyebab & solusi |
|---|---|
| Poster/foto 404 setelah upload | `public/storage` belum ada: jalankan `php artisan storage:link` (atau buat volume di Railway). |
| Upload ditolak "Format poster harus jpg, jpeg, png, atau webp" / "maksimal 2 MB" | Tipe/ukuran tidak sesuai aturan bagian 3.1; kompres gambar atau ubah format. |
| Upload poster 403 | Hanya admin; login dengan akun role `admin`. |
| `/api/anime` 429 | Batas 60 permintaan/menit per IP; tunggu sesuai `Retry-After`. |
| `/api/anime/abc` 404 | Parameter harus id numerik. |
| Test gagal `could not find driver` | Aktifkan ekstensi `pdo_sqlite` (dan `sqlite3`) di PHP yang dipakai. |
| `php artisan` gagal setelah config di-cache | Hapus cache: `php artisan optimize:clear`. |
| Aset CSS/JS lama setelah deploy | Hard refresh browser. |
| Masalah lain (vhost Laragon, cURL SSL, dll.) | Lihat `docs/CATATAN_TIM.md`. |

---

## 10. Dokumentasi Lain

- API sendiri: `docs/API.md`
- Deploy Railway: `docs/DEPLOY_RAILWAY.md`
- ERD: `docs/erd.png` (sumber SVG `docs/erd.svg`)
- Screenshot halaman: `docs/screenshots/` (7 screenshot tampilan baru sudah ada: 6 desktop 1440x900 + 1 mobile 390x844; daftar yang belum diambil ada di `docs/screenshots/README.md`)
- Laporan: `docs/laporan.pdf` (sumber `docs/laporan.html`)
- Arsitektur & peta kode: `docs/ARSITEKTUR.md`
- Desain & token: `docs/DESIGN.md`, `docs/design-tokens.json`
- Rencana kerja & pembagian tugas tim: `docs/RENCANA_KERJA_TIM.md`
- Penjelasan peran C (Database + Integrasi API) + tanya jawab presentasi: `docs/PENJELASAN_PERAN_C.md` (versi PDF: `docs/PENJELASAN_PERAN_C.pdf`)
- Penjelasan kode peran C baris per baris: `docs/PENJELASAN_KODE_PERAN_C.md` (versi PDF: `docs/PENJELASAN_KODE_PERAN_C.pdf`)
- Catatan tim, operasional, deploy, dan troubleshooting: `docs/CATATAN_TIM.md`
- Handoff status pengerjaan: `HANDOFF_CLAUDE.md`
