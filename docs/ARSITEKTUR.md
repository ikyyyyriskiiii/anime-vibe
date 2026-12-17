# Anime Vibe - Peta Arsitektur & Alur Aplikasi

Dokumen ini adalah ringkasan lengkap isi website `D:\laragon\www\anime-vibe` untuk agent / developer berikutnya. Semua isi ditulis berdasarkan pembacaan kode langsung (bukan asumsi). Cukup baca dokumen ini + file yang disebut di sini, tidak perlu membaca seluruh project.

Terakhir diverifikasi: 17 Desember 2026, setelah `git pull` ke HEAD `554d686` (Laravel 12.77.0, PHP ^8.2). `php artisan test` lulus 43 test / 151 assertion.

---

## 1. Ringkasan Singkat

Aplikasi web **koleksi anime pribadi** (proyek akhir Pemrograman Web Lanjut / PWL).
Fitur inti:

- Mencari anime dari API publik **Jikan v4 (MyAnimeList)**, dengan **cadangan otomatis AniList GraphQL** bila Jikan gagal/timeout.
- Menyimpan hasil pencarian API ke database lokal (impor satuan via form, impor massal via centang).
- CRUD **Anime**, **Rak** (rak buku pribadi), dan **Ulasan** (rating + foto hasil tonton), lengkap dengan validasi Bahasa Indonesia, flash message, `old()`, konfirmasi hapus.
- Menandai **favorit** dan mencatat **progres episode** secara AJAX (JSON), status otomatis jadi "Selesai" bila progres mencapai total episode.
- Autentikasi (register/login/logout), 2 role (`admin`, `user`), Gate (`kelola-anime`, `kelola-progres`, `kelola-rak`, `kelola-ulasan`), halaman 403. Login dibatasi throttle 10 percobaan/menit.
- Upload file (poster anime ke `storage/app/public/posters`, foto ulasan ke `storage/app/public/ulasan`).
- REST API milik sendiri (read-only): `/api/anime` dan `/api/anime/{id}`.
- Halaman admin untuk melihat & menghapus pengguna (`/admin/pengguna`).
- Impor katalog umum dari dump SQL lewat perintah Artisan `anime:import-katalog` (14.226 anime, tanpa genre Hentai/Ecchi).
- Hasil pencarian/impor dari Jikan & AniList **menyaring item bergenre Hentai/Ecchi** (item dibuang dari hasil, `isAdult: false` di query AniList).
- **Sudah di-deploy online** di Railway lewat Docker (`Dockerfile` + `docker/entrypoint.sh` + `railway.json`, auto-deploy tiap push ke `main`).

Tampilan: Blade + CSS manual (tanpa framework CSS), tema gelap, latar (background) menampilkan poster anime terpilih dan memutar trailer YouTube-nya di belakang halaman.

---

## 2. Stack & Versi

| Komponen | Keterangan |
|---|---|
| Framework | Laravel 12 (`laravel/framework ^12.0`), struktur skeleton lama (ada `app/Http/Kernel.php`, `app/Console/Kernel.php`, `app/Providers/*`) tapi registrasi middleware utama ada di `bootstrap/app.php` |
| PHP | `^8.2` |
| HTTP Client | `guzzlehttp/guzzle ^7.9` (dipakai `JikanService`, `AniListService`) |
| Auth/API token | `laravel/sanctum ^4.0` (terpasang, tetapi API berjalan tanpa auth) |
| Database | MySQL/MariaDB, database `anime_vibe` (Laragon) |
| Frontend build | `vite` ^4 + `axios` ADA di `package.json` tetapi **tidak dipakai**; aset publik manual di `public/css/app.css`, `public/js/*.js`, dirender dengan `asset()` |
| Cache / Session / Storage | `CACHE_STORE=file`, `SESSION_DRIVER=file`, `FILESYSTEM_DISK=public` (dari `.env.example`/`.env`) |
| Provider terdaftar | Hanya `App\Providers\AppServiceProvider` (lihat `bootstrap/providers.php`) |
| Deploy | Docker multi-stage (`composer:2` -> `php:8.3-apache`), `docker/entrypoint.sh`, `railway.json` (healthcheck `/up`), Railway (`web-production-0fb21c05.up.railway.app`) |
| Lain-lain | `bootstrap/app.php`: alias middleware `role` + `trustProxies(at: '*')`; `config/services.php`: `jikan`, `anilist` |

Catatan: `composer.json` mendefinisikan script `npm run build` = `vite build`, tetapi tidak ada `vite.config.js` entry yang dipakai (file ada, tapi layout memakai `asset('css/app.css')`, bukan `@vite`).

---

## 3. Peta Direktori Penting

```
app/
  Console/Commands/
    ImportAnimeKatalog.php     -> perintah `anime:import-katalog` (impor dump SQL katalog; skip bila sudah ada, --force untuk impor ulang)
  Http/Controllers/
    AnimeController.php        -> home, koleksi, CRUD anime, impor Jikan, favorit, progres
    RakController.php          -> CRUD rak pribadi
    UlasanController.php       -> CRUD ulasan + foto ulasan
    AdminController.php        -> daftar & hapus pengguna (khusus admin)
    Auth/AuthController.php    -> register, login, logout
    Api/AnimeApiController.php -> REST API read-only
  Http/Middleware/RoleMiddleware.php  -> alias middleware "role" (role:admin)
  Http/Resources/
    AnimeResource.php          -> transformasi JSON anime
    UlasanResource.php         -> transformasi JSON ulasan
  Models/                      -> Anime, Rak, Ulasan, User
  Services/
    JikanService.php           -> klien Jikan v4 + normalisasi data
    AniListService.php         -> klien AniList GraphQL + normalisasi data ke bentuk Jikan
    AnimeApiService.php        -> orkestrator: coba Jikan dulu, fallback AniList
  Providers/AppServiceProvider.php -> definisi Gate + view pagination custom

bootstrap/
  app.php                      -> registrasi routing web/api + alias middleware "role" + trustProxies('*')

Dockerfile                     -> build multi-stage (composer:2 -> php:8.3-apache) + ekstensi pdo_mysql/mbstring/curl
docker/entrypoint.sh           -> skrip start container (migrasi, seed opsional, impor katalog, cache, Apache)
railway.json                   -> builder DOCKERFILE + healthcheck /up
.dockerignore                  -> exclude .git, .env, vendor, docs, tests, storage runtime, dll

routes/
  web.php                      -> semua route halaman (32 route total di app)
  api.php                      -> 2 route API
  console.php                  -> hanya command "inspire" bawaan (command aplikasi: app/Console/Commands)

resources/views/
  layouts/app.blade.php        -> layout utama (head, background, topbar, alert, footer, @stack scripts)
  layouts/_navbar.blade.php    -> menu navigasi (Beranda, Koleksi, Impor, Rak, Pengguna [admin], + Tambah, Keluar/Masuk/Daftar)
  anime/home.blade.php         -> beranda (statistik + menu fitur + list lanjut/favorit/terbaru)
  anime/index.blade.php        -> koleksi: kolom kiri grid kartu + filter, kolom kanan panel detail
  anime/show.blade.php         -> halaman detail anime + trailer + ulasan
  anime/import.blade.php       -> halaman impor Jikan (AJAX)
  anime/_form.blade.php        -> form bersama create/edit (ada pencarian Jikan ke form)
  anime/create.blade.php, edit.blade.php
  rak/index.blade.php, create.blade.php, edit.blade.php, _form.blade.php
  ulasan/_form.blade.php, edit.blade.php   (create ulasan ada di dalam show.blade.php)
  auth/login.blade.php, register.blade.php
  admin/pengguna.blade.php
  errors/403.blade.php
  pagination/simple.blade.php  -> dipakai sebagai default pagination view
  welcome.blade.php            -> ada di repo tapi TIDAK direferensikan route mana pun (sisa bawaan)

public/
  css/app.css                  -> seluruh styling (589 baris)
  js/anime-index.js            -> panel detail koleksi, latar poster/trailer, favorit & progres AJAX
  js/anime-form.js             -> pencarian Jikan yang mengisi otomatis form create/edit
  js/anime-import.js           -> pencarian + impor massal di halaman impor
  storage -> symlink ke storage/app/public (sudah ada di lokal)

database/
  migrations/                  -> 9 migration aplikasi + 4 bawaan Laravel
  seeders/DatabaseSeeder.php   -> akun admin (sandi dari env ADMIN_PASSWORD; kosong = sandi acak tak diketahui) + akun demo (env DEMO_PASSWORD, default 'password'), 2 rak, 4 anime contoh; pakai updateOrCreate
  data/anime_katalog.sql       -> dump katalog 14.226 anime (user_id NULL, ~13 MB, tanpa genre Hentai/Ecchi), BELUM diimpor ke DB lokal (DB lokal saat cek: 7 anime, 2 user, 2 rak, 0 ulasan)
  factories/UserFactory.php

docs/                          -> erd.png, erd.svg, laporan.html, laporan.pdf, screenshots/, dan dokumen ini
```

---

## 4. Skema Database

Empat tabel aplikasi (plus tabel bawaan Laravel: `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`).

### users
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string unique | |
| password | string | hashed |
| role | string(20) default `user` | nilai: `admin` / `user` (migration `add_role_to_users_table`) |
| timestamps | | |

### rak
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| user_id | FK -> users.id | `cascadeOnDelete` (rak ikut terhapus saat user dihapus) |
| nama_rak | string(120) | |
| deskripsi | text nullable | |

### anime
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| mal_id | unsignedInteger nullable unique | ID MyAnimeList; awalnya bernama `anilist_id` lalu di-rename migration `000014` |
| user_id | bigint nullable FK -> users.id | `nullOnDelete`; **NULL = baris katalog umum hasil impor massal** |
| rak_id | bigint nullable FK -> rak.id | `nullOnDelete` |
| judul | string(200) | |
| judul_alternatif | string(200) nullable | |
| tahun | unsignedSmallInteger nullable | validasi 1917-2100 |
| status | string(50) default `Belum ditonton` | enum aplikasi: `Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`, `Dibatalkan` |
| genre | string(200) nullable | **genre disimpan sebagai satu string dipisah koma**, mis. `Action, Fantasy` |
| favorit | boolean default false | |
| skor | decimal(4,2) nullable | 0-10 |
| episode | unsignedSmallInteger nullable | total episode |
| episode_ditonton | unsignedSmallInteger nullable | |
| sinopsis | text nullable | |
| catatan | text nullable | catatan pribadi pemilik |
| poster_url | string(500) nullable | bisa URL eksternal (Jikan/AniList) atau URL hasil upload `asset('storage/posters/...')` |
| trailer_youtube_id | string(32) nullable | hanya ID video YouTube, bukan URL |
| timestamps | | |

### ulasan
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| anime_id | FK -> anime.id | `cascadeOnDelete` |
| user_id | FK -> users.id | `cascadeOnDelete` |
| rating | unsignedTinyInteger | 1-10 |
| tanggal_tonton | date nullable | |
| komentar | text nullable | maks 1000 karakter (validasi) |
| foto_hasil | string(255) nullable | path relatif di disk `public`, mis. `ulasan/xxxx.jpg` |
| timestamps | | |

### Relasi Eloquent
- `User hasMany Rak`, `User hasMany Ulasan`; helper `User::isAdmin()` (`role === 'admin'`).
- `Rak belongsTo User`, `Rak hasMany Anime`.
- `Anime belongsTo User`, `Anime belongsTo Rak`, `Anime hasMany Ulasan`; tabel eksplisit `anime`.
  - `$appends = ['genre_list']` -> accessor `getGenreListAttribute()` memecah kolom `genre` menjadi array (selalu ikut di JSON model).
  - `getStatusBadgeAttribute()` -> memetakan status ke nama warna badge (`info/success/warning/danger/muted`), dipakai di `show.blade.php`.
  - `favorit` di-cast boolean.
- `Ulasan belongsTo Anime`, `Ulasan belongsTo User`; `tanggal_tonton` di-cast `date`.

Eager loading dipakai di `AnimeController::show` (`rak`, `ulasan.user`), `RakController::index` (`user`, `withCount('anime')`), `AdminController::pengguna` (`withCount(['rak','ulasan'])`), `AnimeApiController` (`rak`, `ulasan.user`).

---

## 5. Daftar Route Lengkap

Total 32 route (lihat `php artisan route:list`).

### Publik (tanpa login)
| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/` | `home` | `AnimeController@home` -> `anime.home` |
| GET | `/daftar` | `register` | `AuthController@showRegister` |
| POST | `/daftar` | `register.store` | `AuthController@register` |
| GET | `/masuk` | `login` | `AuthController@showLogin` |
| POST | `/masuk` | `login.store` | `AuthController@login` (throttle `10,1`: maks 10 percobaan/menit) |
| POST | `/keluar` | `logout` | `AuthController@logout` (di luar grup auth, form di navbar) |
| GET | `/anime` | `anime.index` | `AnimeController@index` |
| GET | `/anime/{anime}` | `anime.show` | `AnimeController@show` (sengaja didaftarkan paling akhir di file) |

### Wajib login (middleware `auth`), urutan penting
| Method | URI | Name | Handler | Respons |
|---|---|---|---|---|
| GET | `/anime/create` | `anime.create` | `AnimeController@create` | view form |
| POST | `/anime` | `anime.store` | `AnimeController@store` | redirect + flash |
| GET | `/anime/import` | `anime.import` | `AnimeController@importForm` | view impor |
| GET | `/anime/cari-jikan?q=` | `anime.cari-jikan` | `AnimeController@cariJikan` | JSON `{results}` atau 502 `{error}` |
| POST | `/anime/import-jikan` | `anime.import-jikan` | `AnimeController@importJikan` | JSON `{tersimpan, dilewati}` |
| GET | `/anime/{anime}/edit` | `anime.edit` | `AnimeController@edit` | view form (Gate `kelola-anime`) |
| PUT | `/anime/{anime}` | `anime.update` | `AnimeController@update` | redirect (Gate) |
| DELETE | `/anime/{anime}` | `anime.destroy` | `AnimeController@destroy` | redirect (Gate) |
| POST | `/anime/{anime}/favorit` | `anime.favorit` | `AnimeController@toggleFavorit` | JSON `{favorit}` (Gate) |
| PATCH | `/anime/{anime}/progres` | `anime.progres` | `AnimeController@updateProgres` | JSON `{episode_ditonton, status}` (Gate) |
| GET/POST/GET/PUT/DELETE | `/rak`, `/rak/create`, `/rak/{rak}/edit`, `/rak/{rak}` | resource `rak` kecuali `show` | `RakController` | |
| POST | `/anime/{anime}/ulasan` | `ulasan.store` | `UlasanController@store` | redirect ke detail anime |
| GET | `/ulasan/{ulasan}/edit` | `ulasan.edit` | `UlasanController@edit` | view (Gate `kelola-ulasan`) |
| PUT | `/ulasan/{ulasan}` | `ulasan.update` | `UlasanController@update` | redirect (Gate) |
| DELETE | `/ulasan/{ulasan}` | `ulasan.destroy` | `UlasanController@destroy` | redirect (Gate) |

### Khusus admin (grup `auth` + `role:admin`)
| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/admin/pengguna` | `admin.pengguna` | `AdminController@pengguna` |
| DELETE | `/admin/pengguna/{user}` | `admin.pengguna.hapus` | `AdminController@hapusPengguna` |

### REST API (prefix `/api`, middleware `api`, tanpa login)
| Method | URI | Handler | Keterangan |
|---|---|---|---|
| GET | `/api/anime` | `AnimeApiController@index` | JSON `AnimeResource::collection`, paginasi. Query: `q` (judul/judul_alternatif LIKE), `status` (exact), `genre` (LIKE `%genre%`, longgar), `per_page` (default 20, clamp 1-100). Urut selalu `judul` ASC. |
| GET | `/api/anime/{anime}` | `AnimeApiController@show` | Satu anime + `rak` + `ulasan.user`; tidak ada -> 404 JSON |

Format item `AnimeResource`: `id, mal_id, judul, judul_alternatif, tahun, status, genre, favorit(bool), skor(float|null), episode, episode_ditonton, sinopsis, poster_url, rak {id, nama_rak}|null, ulasan[], created_at`. `UlasanResource`: `id, rating, tanggal_tonton, komentar, foto_hasil_url, pengguna (nama), created_at`.

**Urutan route penting**: `/anime/create`, `/anime/import`, `/anime/cari-jikan` harus tetap di atas `/anime/{anime}` agar tidak tertangkap route model binding. Saat menambah route statis baru di bawah prefix `/anime/...`, letakkan sebelum baris `Route::get('/anime/{anime}', ...)`.

---

## 6. Controller: Perilaku Detail

### AnimeController (`app/Http/Controllers/AnimeController.php`)
- `home()`: hitung statistik via query `Anime` (total, selesai, sedang, favorit, jumlah episode ditonton, rata-rata skor), ambil 4 "Sedang ditonton" terbaru, 4 favorit terbaru, 6 anime terbaru. Catatan: tidak ada filter per user, hitungan mencakup seluruh baris katalog.
- `index(Request)`: filter `q` (judul / judul_alternatif LIKE), `genre` (karena kolom string koma: exact atau LIKE `genre, %`, `%, genre`, `%, genre, %`), `status`, `favorit=1`; sort `baru` (default `created_at desc, id desc`), `judul`, `skor`, `tahun`; paginasi 24 per halaman + `withQueryString()`. Daftar genre tanpa duplikat (case-insensitive, natural sort) di-cache `Cache::remember('anime.genres', 600, ...)`.
- `create()` / `edit()`: kirim daftar rak milik user login ke view. `edit` memanggil `Gate::authorize('kelola-anime', $anime)`.
- `store()`: validasi `validatedData()`, kalau ada `poster_file` disimpan ke `posters/` di disk `public` lalu `poster_url = asset('storage/'.$path)`, `user_id` diisi user login, `Anime::create`, `Cache::forget('anime.genres')`, redirect ke koleksi dengan flash sukses.
- `update()`: Gate; kalau upload poster baru, hapus file poster lama (hanya jika URL diawali `asset('storage/')`), simpan baru, `Cache::forget('anime.genres')`.
- `destroy()`: Gate; hapus poster lama dari storage, hapus record (ulasan ikut terhapus karena `cascadeOnDelete`), `Cache::forget('anime.genres')`.
- `toggleFavorit()`: Gate `kelola-progres` (pemilik, admin, atau baris katalog `user_id NULL`); balik boolean `favorit`, balas JSON `{favorit}`.
- `updateProgres()`: Gate `kelola-progres`; validasi `episode_ditonton` int 0-10000; kalau melebihi total `episode` di-clamp ke `episode`; kalau `episode_ditonton >= episode` maka `status` otomatis `Selesai`; balas JSON `{episode_ditonton, status}`.
- `importJikan(Request)`: validasi `items` array 1-20 item (field per item: mal_id, judul, judul_alternatif, tahun, skor, episode, genre, sinopsis, poster_url, trailer_youtube_id). Duplikat dicek dengan `mal_id` (jika ada) **atau** `judul`; duplikat -> dihitung `dilewati`. Item baru: `status = 'Belum ditonton'`, `user_id = user login`. Jika ada yang tersimpan -> `Cache::forget('anime.genres')`. Balas `{tersimpan, dilewati}`.
- `cariJikan(Request, AnimeApiService)`: ambil `q`, kosong -> `{results: []}`; panggil `$api->cari($q)`; `null` (kedua API gagal) -> HTTP 502 `{error: 'Jikan dan AniList sedang tidak bisa dihubungi. Coba lagi nanti.'}`; sukses -> `{results: [...]}`.
- `validatedData()`: aturan validasi + pesan Bahasa Indonesia. Penting: `rak_id` divalidasi `exists('rak','id')->where('user_id', user login)` sehingga user tidak bisa memilih rak milik orang lain. `favorit` selalu di-normalisasi `$request->boolean('favorit')`. `poster_file`: `image|mimes:jpg,jpeg,png,webp|max:2048` (KB = 2 MB). `poster_url`: `url|max:500`. `trailer_youtube_id`: regex `^[A-Za-z0-9_-]*$`.

### RakController
- `index`: hanya rak milik user login, `with('user')->withCount('anime')`, terbaru dulu.
- `store`: rak dibuat lewat relasi `$request->user()->rak()->create(...)` -> `user_id` tidak diambil dari input.
- `edit/update/destroy`: dicek `Gate::authorize('kelola-rak', $rak)`.
- `destroy`: baris anime yang memakai rak ini tidak dihapus, `rak_id` menjadi NULL (`nullOnDelete`).

### UlasanController
- `store(Request, Anime $anime)`: validasi rating 1-10 wajib, tanggal opsional, komentar maks 1000, `foto_hasil` gambar jpg/jpeg/png/webp maks 2 MB; foto disimpan ke `ulasan/` di disk `public` (yang disimpan hanya path relatif); dibuat lewat `$anime->ulasan()->create($data + ['user_id' => auth])`. Redirect ke `anime.show`.
- `edit/update/destroy`: Gate `kelola-ulasan` (pemilik ulasan atau admin). Saat ganti/hapus foto, file lama dihapus dari disk `public`.

### AuthController (`app/Http/Controllers/Auth/AuthController.php`)
- `register`: validasi name, email unik, password min 6 + `confirmed`; `role` selalu `'user'`; langsung `Auth::login`.
- `login`: `Auth::attempt` dengan opsi `remember`; gagal -> balik dengan flash `error` dan input email saja; sukses -> `session()->regenerate()` lalu redirect `intended(route('home'))`.
- `logout`: `Auth::logout`, invalidasi session, regenerate token, redirect home.

### AdminController
- `pengguna`: semua user + jumlah rak & ulasan.
- `hapusPengguna`: tidak boleh menghapus akun sendiri (flash error); user dihapus (rak & ulasan ikut terhapus via cascade; anime milik user tetap ada dengan `user_id` NULL karena `nullOnDelete`).

### AnimeApiController (`app/Http/Controllers/Api/`)
- Read-only, tanpa gate/auth. Lihat tabel route di atas.

---

## 7. Service API Eksternal & Alur Fallback

Konfigurasi di `.env` -> dibaca `config/services.php`:
`JIKAN_URL` (default `https://api.jikan.moe/v4/`), `JIKAN_TIMEOUT` (10), `ANILIST_URL` (default `https://graphql.anilist.co`), `ANILIST_TIMEOUT` (10).

### JikanService
- `cari($kata)`: cache `jikan.cari.<md5(kata lowercase)>` selama 600 detik; HTTP `GET anime?q=...&limit=8&sfw=true`. Mengembalikan `null` bila API gagal (Guzzle error / status != 200 setelah retry), `[]` bila kosong, atau array hasil ternormalisasi.
- `get($path, $query, $attempts=3)`: `http_errors=false`; status 429 -> tidur 1 detik lalu ulang (retry), status lain != 200 -> `null`.
- `normalisasi($m)`: butuh `mal_id > 0` dan judul (`title` fallback `title_english`); **jika salah satu genre `Hentai`/`Ecchi` (case-insensitive) -> return `null` (item dibuang)**; menghasilkan key: `mal_id, judul, judul_alternatif, tahun, skor (2 desimal), episode, genre (gabung koma, maks 200 char), sinopsis (maks 65000), poster_url (jpg large -> jpg -> webp large), trailer_youtube_id`.
- `halaman($path, $query, $attempts=4)`: ambil `data` array dari endpoint Jikan apa pun.

### AniListService
- GraphQL POST ke `ANILIST_URL`; `FIELDS` meminta `idMal title{romaji english} seasonYear averageScore episodes genres description coverImage{extraLarge large} trailer{id site}`.
- `cari($kata)`: query `Page(page:1, perPage:8) media(search, type: ANIME, isAdult: false, sort: SEARCH_MATCH)`; cache `anilist.cari.<md5>` 600 detik.
- `normalisasi($m)`: bentuk output **sama persis** dengan JikanService (supaya kompatibel dengan `importJikan`); **genre `Hentai`/`Ecchi` -> return `null`**; skor AniList (0-100) dibagi 10; deskripsi dibersihkan dari HTML (`<br>` -> newline, `strip_tags`, `html_entity_decode`); `mal_id` = `idMal` (boleh null); trailer hanya jika `site === 'youtube'`.
- `halamanBerjalan($page, $limit)` dan `halamanMusim($tahun, $musim, $page, $limit)` tersedia (query juga memakai `isAdult: false`), **tetapi belum dipanggil route/controller mana pun**. Sinkronisasi katalog sekarang tidak lewat API, melainkan perintah Artisan `anime:import-katalog` dari dump SQL.

### AnimeApiService (pintu masuk yang dipakai controller)
- `cari($kata)`: coba `JikanService::cari`; jika hasil `null` (gagal), coba `AniListService::cari`. `[]` (tidak ditemukan) dari Jikan **tidak** memicu fallback.
- `halamanBerjalan` / `halamanMusim`: sama, Jikan dulu (`seasons/now`, `seasons/{tahun}/{musim}`), lalu AniList. Belum dipakai controller. Perintah `anime:import-katalog` juga tidak memanggil service ini (hanya menjalankan baris `INSERT` dari dump SQL).
- Controller `AnimeController::cariJikan` menerima service via dependency injection; Blade/JS tidak pernah memanggil API publik langsung (semua lewat server Laravel). Pengecualian: poster eksternal (`poster_url`) dan YouTube iframe/IFrame API dimuat langsung oleh browser.

---

## 8. Alur Halaman & Frontend

### Layout (`resources/views/layouts/app.blade.php`)
- `<html lang="id">`, meta color-scheme dark, CSS `public/css/app.css`.
- `<body data-jikan-search-url="{{ route('anime.cari-jikan') }}">` -> dipakai `anime-form.js`.
- Struktur: `.bg` (bg-poster img `#bg-poster-img`, div `#bg-video` untuk player YouTube, shade) -> `header.topbar.panel` (brand + `@include('layouts._navbar')`) -> `main` dengan `@yield('main-class')` (`page`, `layout`, `page home`, `page narrow`) -> alert `success`/`error` dari session -> `@yield('content')` -> footer -> `@stack('scripts')`.
- `_navbar.blade.php`: link aktif ditentukan dari `request()->routeIs(...)`; menu khusus `@auth` (Impor, Rak, Pengguna khusus admin, + Tambah, form POST Keluar dengan nama user); tamu melihat Masuk & Daftar. Ada `@yield('topbar')` (tidak dipakai view mana pun saat ini).

### Beranda (`/`, `anime/home.blade.php`)
Statistik 6 kartu, 4 kartu "Menu fitur", daftar "Lanjut menonton" (status Sedang ditonton), "Favorit", "Terbaru ditambahkan". Semua data disiapkan `AnimeController::home`.

### Koleksi (`/anime`, `anime/index.blade.php`) - dua kolom
- Kolom kiri: form GET `#search-form` (`q`, `genre`, `status`, `sort`, `favorit`), judul hasil + jumlah total, grid kartu `.card[data-id]` (tombol, bukan link) berisi poster, judul (prefix ★ bila favorit), skor, tahun. Paginasi memakai `pagination.simple`.
- Kolom kanan: panel `#detail-panel` dengan state kosong `#detail-empty` dan `#detail-content` (hidden sampai kartu dipilih). Field: judul, skor, episode, status, tahun, judul alternatif, chip genre, sinopsis, catatan (hidden bila kosong), link "Lihat halaman", link Edit, form DELETE. **Khusus `@auth`**: kotak input progres + tombol Simpan (`#detail-progres`, `#detail-progres-save`) dan tombol favorit (`#detail-favorit`). Tamu tidak melihat dua kontrol itu.
- Data yang dipakai JS: `window.ANIME_DATA = @json($anime->items())` (hanya item halaman aktif, termasuk `genre_list` karena `$appends`), `window.ANIME_BASE = url('/anime')`, `window.CSRF_TOKEN`.

`public/js/anime-index.js` (IIFE, vanilla JS):
- Klik kartu -> `selectAnime()` mengisi panel detail, ganti poster latar (`setPoster`, class `.is-visible`), putar trailer latar YouTube tanpa suara (`playTrailer` via `https://www.youtube.com/iframe_api`; timeout 6-8 detik, destroy player saat ganti, token anti-race).
- Simpan ID terakhir dipilih di `localStorage` key `animevibe.lastId`; saat load, kalau ID ada di halaman, otomatis dipilih ulang.
- Ganti dropdown filter -> form langsung submit (server-side).
- Tombol favorit -> `POST /anime/{id}/favorit` (JSON, CSRF header) lalu update UI + judul kartu.
- Tombol Simpan progres -> `PATCH /anime/{id}/progres` body `{episode_ditonton}` lalu update input & teks status di panel. Nilai kosong dikirim null.
- Elemen yang tidak ada untuk tamu (`#detail-progres`, `#detail-progres-save`, `#detail-favorit`) dijaga `if (el...)` di JS supaya tidak error.
- Catatan: link Edit / form Hapus di panel detail tetap dirender untuk semua pengunjung; otorisasi sebenarnya ada di server (Gate -> 403 / redirect login untuk tamu).

### Detail anime (`/anime/{id}`, `anime/show.blade.php`)
Poster, fakta (tahun, skor, episode, status badge + badge favorit, progres), catatan, chip genre, sinopsis, iframe YouTube bila ada `trailer_youtube_id`, nama rak (link ke `/rak`). Seksi ulasan: jumlah ulasan, form tambah (hanya `@auth`, di dalam `<details>`), daftar ulasan (nama, rating, tanggal, komentar, foto `asset('storage/'.foto_hasil)`), tombol Edit/Hapus hanya bagi yang lolos `@can('kelola-ulasan', $u)`. Header halaman: tombol Edit & Hapus hanya dirender di dalam `@can('kelola-anime', $anime)` (pemilik atau admin; untuk anime katalog `user_id NULL` hanya admin).

### Form tambah/edit anime (`anime/_form.blade.php`)
Blok pencarian Jikan (`#anilist-q`, `#anilist-btn`, `#anilist-results`) + field: judul, judul_alternatif, tahun, status (select 5 opsi), genre, skor, episode, episode_ditonton, favorit (checkbox), poster_file (file), rail rak (hanya muncul bila user punya rak), poster_url, trailer_youtube_id, catatan, sinopsis. `public/js/anime-form.js`: tombol Cari memanggil `data-jikan-search-url` (`GET /anime/cari-jikan?q=`), render tombol hasil, klik hasil -> isi otomatis field form; jika gagal tampilkan pesan. Form memakai `enctype="multipart/form-data"`.

### Impor massal (`/anime/import`, `anime/import.blade.php`)
`public/js/anime-import.js`: input `#import-q`, tombol `#import-btn` -> `GET /anime/cari-jikan`; hasil dirender sebagai checkbox (default tercentang) + poster + teks `judul (tahun) - genre`; tombol `#import-submit` mengirim `POST /anime/import-jikan` body JSON `{items: [...]}` dengan header `X-CSRF-TOKEN`; respons `{tersimpan, dilewati}` ditampilkan lalu redirect ke `/anime`. Batas 20 item per request divalidasi di server.

### Rak (`/rak`)
Daftar kartu rak (nama, deskripsi, jumlah anime via `withCount`) + Edit/Hapus. Form create/edit bersama di `rak/_form.blade.php` (isi form ada di dalam `<form>`-nya sendiri, sedangkan form anime dibungkus di `create.blade.php`/`edit.blade.php`).

### Ulasan
Tambah dari halaman detail; edit lewat `ulasan/edit.blade.php`, form bersama `ulasan/_form.blade.php` (field rating, tanggal_tonton, komentar, foto_hasil).

### Auth & Admin
`auth/login.blade.php` (email, password, remember), `auth/register.blade.php` (name, email, password, konfirmasi). `admin/pengguna.blade.php`: tabel Nama, Email, Role, Rak, Ulasan, Aksi (tombol Hapus, kecuali akun sendiri).

### 403
`errors/403.blade.php` dipakai untuk `abort(403)` dari `RoleMiddleware` maupun `Gate::authorize` (format halaman penuh, butuh `route('home')`).

---

## 9. Autentikasi & Otorisasi

- Middleware `auth` melindungi semua halaman olah data; tamu diarahkan ke route `login` (JSON request -> 401).
- `POST /masuk` memakai middleware `throttle:10,1` (maksimal 10 percobaan login per menit per klien).
- Middleware alias `role` didaftarkan di `bootstrap/app.php` -> `App\Http\Middleware\RoleMiddleware`. `role:admin` menolak user non-admin dengan `abort(403, 'Anda tidak memiliki akses ke halaman ini.')`.
- `bootstrap/app.php` memasang `$middleware->trustProxies(at: '*')` (diperlukan agar skema/URL benar di belakang proxy Railway).
- Gate di `AppServiceProvider::boot()` (**4 Gate**):
  - `kelola-anime`: admin ATAU `anime.user_id === user.id` (hanya pemilik; katalog umum `user_id NULL` TIDAK lagi boleh diedit user biasa)
  - `kelola-progres`: admin ATAU `anime.user_id === null` (katalog umum) ATAU `anime.user_id === user.id` (dipakai favorit & progres)
  - `kelola-rak`: admin ATAU `rak.user_id === user.id`
  - `kelola-ulasan`: admin ATAU `ulasan.user_id === user.id`
- Hak akses ringkas:
  | Aksi | User biasa | Admin |
  |---|---|---|
  | Lihat beranda/koleksi/detail/API | ya | ya |
  | Cari & impor Jikan/AniList | ya | ya |
  | Tambah anime (jadi miliknya) | ya | ya |
  | Edit/hapus anime miliknya | ya | ya |
  | Edit/hapus anime katalog (`user_id NULL`) | tidak (403) | ya |
  | Edit/hapus anime milik orang lain | tidak (403) | ya |
  | Favorit & progres (termasuk katalog) | ya | ya |
  | Kelola rak | miliknya saja | semua rak |
  | Tulis/edit/hapus ulasan | miliknya saja | semua ulasan |
  | `/admin/pengguna` + hapus pengguna | tidak (403) | ya |
- Tombol Edit/Hapus di halaman detail (`show.blade.php`) dan menu **Pengguna** di navbar hanya tampil untuk yang berhak; di panel koleksi (`index.blade.php`) tombol favorit & progres hanya tampil untuk `@auth`.
- Privacy yang sudah ada: query rak/user selalu memfilter `user_id`; validasi `rak_id` menjaga kepemilikan rak; route admin lewat middleware role; user tidak bisa hapus akun sendiri di halaman admin.
- Yang masih terbuka: halaman koleksi, beranda, detail, dan API menampilkan seluruh baris `anime` lintas user (tidak ada scoping per user).

---

## 10. Konfigurasi & Environment

`.env` / `.env.example`:
```
APP_NAME="Anime Vibe"
APP_ENV=local
APP_URL=http://localhost            # di Laragon lokal bisa berbeda; asset('storage/...') bergantung pada ini
JIKAN_URL=https://api.jikan.moe/v4/
JIKAN_TIMEOUT=10
ANILIST_URL=https://graphql.anilist.co
ANILIST_TIMEOUT=10
DB_CONNECTION=mysql
DB_DATABASE=anime_vibe
DB_USERNAME=root
DB_PASSWORD=...
CACHE_STORE=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SEED_DEMO=false          # true -> entrypoint Docker menjalankan db:seed saat container start
ADMIN_PASSWORD=          # sandi admin@animevibe.test; kosong = seeder membuat sandi acak (tidak diketahui)
DEMO_PASSWORD=           # sandi user@animevibe.test; kosong = fallback 'password'
```
- File `.env` lokal user belum berisi `SEED_DEMO` / `ADMIN_PASSWORD` / `DEMO_PASSWORD` (per cek setelah pull). `.env.example` sudah.
- `config/services.php` menambahkan key `jikan` dan `anilist`.
- `config/cache.php` default dari `CACHE_STORE`, fallback `file`.
- `config/filesystems.php` disk `public` root `storage/app/public`, url `APP_URL/storage`. Symlink `public/storage` sudah ada di repo lokal (dibuat `php artisan storage:link`).
- `AnimeController::hapusPosterLama()` mencocokkan prefix `asset('storage/')`; jika `APP_URL` berubah setelah poster diupload, URL poster lama bisa tidak cocok dan file lama tidak terhapus. Ini perilaku kode saat ini.
- Production (Railway) memakai variabel yang sama + `MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD` (dipetakan entrypoint ke `DB_*` bila `DB_HOST` kosong), `PORT`, dan `APP_KEY` (bila kosong entrypoint membuat kunci baru tiap start sehingga sesi login reset).
- `.env` berisi `DB_PASSWORD` (tidak ditampilkan di sini). Jangan pernah dump `.env` ke dokumen/chat. Repo GitHub sekarang **public**, jadi jangan commit `.env`, sandi admin production, kredensial DB, atau token Railway.

---

## 11. Data, Seeder, Dump Katalog, Deploy

- `DatabaseSeeder`: `admin@animevibe.test` (role admin, nama "Admin Anime Vibe") memakai sandi dari `env('ADMIN_PASSWORD')`; bila kosong dibuat sandi acak 24 karakter (tidak diketahui, ada warning). `user@animevibe.test` (role user, nama "Pengguna Anime Vibe") memakai `env('DEMO_PASSWORD')`, fallback `'password'`. Keduanya `updateOrCreate` (menjalankan ulang seeder memperbarui sandi, bukan gagal duplikat). Juga membuat rak "Rak Admin" & "Tontonan Favorit" serta 4 anime contoh (Frieren, Cowboy Bebop, FMA Brotherhood, Violet Evergarden).
- `database/data/anime_katalog.sql` (~13 MB, 14.226 baris `INSERT IGNORE INTO anime`): dump katalog umum `user_id NULL`, tanpa Hentai/Ecchi (17 genre). Impor: `php artisan anime:import-katalog` (dump dibaca baris per baris, hanya baris berawalan `INSERT` yang `exec()`; dilewati bila sudah ada baris `anime` dengan `user_id NULL`, kecuali `--force`) atau `mysql -u root anime_vibe < database/data/anime_katalog.sql`. Belum diimpor ke DB lokal saat dokumen ini dibuat (DB lokal: 7 anime, 2 user, 2 rak, 0 ulasan, 0 katalog).
- `database/factories/UserFactory.php` tersedia; test memakai factory untuk user.

### Deploy Docker & Railway (`Dockerfile`, `docker/entrypoint.sh`, `railway.json`)
- Build multi-stage: `composer:2` install `--no-dev`, lalu `php:8.3-apache` + ekstensi `pdo_mysql`, `mbstring`, `curl`; Apache dipaksa `mpm_prefork` (nonaktifkan `mpm_event`/`mpm_worker`), docroot `/var/www/html/public`.
- `docker/entrypoint.sh` saat container start:
  1. Petakan `MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD` -> `DB_*` bila `DB_HOST` kosong.
  2. `APP_KEY` kosong -> generate otomatis (`php artisan key:generate --show`).
  3. Set port Apache sesuai `PORT` (default 8080).
  4. `php artisan migrate --force` dengan retry maks 10x.
  5. Jika `SEED_DEMO=true` -> `php artisan db:seed --force`.
  6. `php artisan anime:import-katalog` (selalu dicoba; otomatis skip bila katalog sudah ada).
  7. `storage:link --force`, `config:cache`, `route:cache`, `view:cache`, `chown storage bootstrap/cache`.
  8. Pastikan `mpm_prefork` aktif, lalu `exec apache2-foreground`.
- `railway.json`: builder `DOCKERFILE`, healthcheck `/up`, restart on failure (maks 3 retry). Auto-deploy tiap push ke branch `main`.
- Volume Railway disarankan di `/var/www/html/storage/app/public` agar upload tidak hilang saat redeploy; container tanpa volume kehilangan file upload tiap deploy.
- URL production: `https://web-production-0fb21c05.up.railway.app`.

---

## 12. Test

`php artisan test` (PHPUnit 11; `phpunit.xml` mengatur SQLite `:memory:`, `CACHE_STORE=array`, `MAIL_MAILER=array`, `SESSION_DRIVER=array`, `FILESYSTEM_DISK=local`). Total 43 method test, 151 assertion. Sudah dijalankan setelah pull: **43 passed (151 assertions)**.

| File | Isi |
|---|---|
| `tests/Feature/AnimeCrudTest.php` (10) | index, tambah anime, validasi judul/status, edit+hapus, tolak hapus milik orang lain, upload poster (sukses & bukan gambar), tulis ulasan + foto, validasi rating, detail menampilkan ulasan |
| `tests/Feature/ApiTest.php` (4) | API index 200 + data, show 200, show 404, filter pencarian API |
| `tests/Feature/AuthTest.php` (5) | register, validasi email duplikat/password, login+logout, kredensial salah ditolak, tamu diarahkan ke login |
| `tests/Feature/BugFixTest.php` (6) | skip duplikat `mal_id` saat impor, tolak rak orang lain, izinkan rak sendiri, hapus anime menghapus file poster, cache genre diperbarui setelah tambah/edit, phpunit memakai cache array |
| `tests/Feature/JikanTest.php` (9) | normalisasi Jikan, tolak item tanpa mal_id/judul, **tolak genre Hentai/Ecchi (Jikan & AniList)**, pesan ramah saat API gagal (502), cari Jikan hasil + tersimpan, fallback AniList saat Jikan gagal, Jikan sukses tidak memanggil AniList, normalisasi AniList, tolak item AniList tanpa judul |
| `tests/Feature/RoleTest.php` (7) | admin buka halaman pengguna, user biasa 403, tolak ubah rak orang lain, **user biasa tidak bisa edit/hapus anime katalog, admin bisa edit/hapus katalog, user biasa tetap bisa favorit & progres katalog**, user kelola rak sendiri |
| `tests/Feature/ExampleTest.php` (1) | GET `/` 200 |
| `tests/Unit/ExampleTest.php` (1) | true is true |

Test Jikan/AniList memakai `Http::fake()` / mock (tidak memanggil jaringan nyata).

---

## 13. Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env (database: anime_vibe)
# isi ADMIN_PASSWORD di .env untuk akun admin lokal (kalau kosong, sandi admin acak)
php artisan migrate --seed
# opsional: impor katalog penuh 14.226 anime
php artisan anime:import-katalog
# alternatif langsung via MySQL:
# mysql -u root anime_vibe < database/data/anime_katalog.sql
php artisan storage:link
php artisan serve
```
Laragon: buka `http://anime-vibe.test` (docroot `public`).
Catatan Windows: bila curl mengeluh `cURL error 60`, set `curl.cainfo` & `openssl.cafile` di `php.ini`. Memory mesin ini: perintah `composer` rusak di PATH; pakai `php "C:/ProgramData/ComposerSetup/bin/composer.phar"`.
Deploy: lihat bagian 11 (Docker + Railway; push ke `main` memicu auto-deploy).

---

## 14. Catatan Penting / Jebakan untuk Agent Berikutnya

1. **Genre = string koma** di kolom `anime.genre`, bukan tabel relasi. Filter web pakai 4 pola LIKE; filter API pakai `LIKE %genre%` (bisa salah cocok, mis. "Action" cocok dengan "Live Action"). `genre_list` accessor yang dipakai frontend.
2. **Cache `anime.genres`** (600 detik) harus di-`forget` setiap ada perubahan genre (sudah dilakukan di store/update/destroy/importJikan). Kalau menambah jalur tulis baru, lupakan juga.
3. **`mal_id` unik** (nullable). Default MySQL mengizinkan banyak NULL. Impor menolak duplikat berdasarkan `mal_id` atau `judul` persis.
4. **Urutan route** `/anime/create`, `/anime/import`, `/anime/cari-jikan` sebelum `/anime/{anime}`.
5. **Halaman koleksi & beranda tidak scoping per user**; semua anime tampil. Sejak update, `kelola-anime` hanya pemilik/admin (katalog umum `user_id NULL` **tidak bisa** diedit/dihapus user biasa); favorit & progres memakai Gate terpisah `kelola-progres` yang tetap mengizinkan user biasa pada katalog.
6. **Katalog** dari dump punya `user_id NULL`; muncul di koleksi/API. Jangan hapus massal tanpa tahu asal data.
7. **`halamanBerjalan` / `halamanMusim`** di service belum dipakai controller. Perintah `anime:import-katalog` (ada di `app/Console/Commands`) hanya mengimpor dump SQL, bukan sinkronisasi dari API; `routes/console.php` tetap hanya `inspire`.
8. **Vite/axios** ada di `package.json` tapi tidak dipakai; CSS/JS murni di `public/`. `npm run build` bukan bagian dari runtime.
9. `resources/views/welcome.blade.php` tidak dipakai.
10. `app/Http/Kernel.php`, `app/Providers/RouteServiceProvider.php`, `AuthServiceProvider.php` dsb adalah sisa skeleton lama; yang aktif mengatur routing & middleware adalah `bootstrap/app.php` + `RouteServiceProvider` tidak terdaftar di `bootstrap/providers.php` (hanya `AppServiceProvider`). Jangan mengandalkan rate limiter di `RouteServiceProvider`.
11. Upload file disimpan di disk `public` (`storage/app/public/...`); URL poster disimpan **absolut** (`asset('storage/...')`), sedangkan `ulasan.foto_hasil` disimpan **relatif** dan diubah jadi URL saat render. Perbedaan ini disengaja di kode saat ini.
12. Halaman detail (`anime.show`) adalah route publik; tombol Edit/Hapus di header sekarang dibungkus `@can('kelola-anime', $anime)` sehingga hanya pemilik/admin yang melihatnya. Di panel koleksi (`index.blade.php`) link Edit & form Hapus masih dirender untuk semua orang, tetapi server menolak lewat Gate (403) dan tamu diarahkan ke login.
13. `docs/screenshots/` berisi nama file lama (`03-statistik.png`, `04-saran.png`, `08-dashboard.png`) yang tidak cocok dengan halaman sekarang; jangan dijadikan acuan fitur.
14. `docs/laporan.pdf` / `laporan.html` / `erd.*` adalah dokumen laporan proyek, bukan sumber kebenaran kode.
15. **Sandi admin**: seeder memakai `ADMIN_PASSWORD` dari env; kalau kosong, sandi acak yang tidak diketahui dibuat dan dicetak sebagai warning. `DEMO_PASSWORD` kosong = `password`. Seeder memakai `updateOrCreate`, jadi menjalankan ulang `db:seed` akan menimpa sandi akun tersebut. Di production nilainya ada di Railway Variables, bukan di repo.
16. **Repo public & auto-deploy**: push ke `main` otomatis build/deploy Railway. Jangan commit `.env`, sandi, token, atau kredensial. `docker/entrypoint.sh` menjalankan `migrate --force`, seed hanya bila `SEED_DEMO=true`, `anime:import-katalog`, cache config/route/view, dan `APP_KEY` kosong akan di-generate ulang tiap start (sesi login ikut reset). Tanpa volume di `/var/www/html/storage/app/public`, upload hilang tiap redeploy.
17. **Filter konten dewasa** ada di `normalisasi()` kedua service (genre `Hentai`/`Ecchi` -> `null`, item dibuang) plus `isAdult: false` di query AniList. Kalau menambah sumber data/impor baru, terapkan filter yang sama; dump katalog juga sudah bersih (14.226 baris).
18. **Throttle login** `throttle:10,1` di `POST /masuk`; test yang memanggil login berulang dalam satu test bisa terkena limit bila lebih dari 10 kali.
19. **`trustProxies(at: '*')`** di `bootstrap/app.php` penting untuk HTTPS/URL di belakang proxy Railway; `asset('storage/...')` dan URL poster bergantung pada skema/URL yang benar.

---

## 15. Ide Cakupan File Jika Perlu Mengubah Sesuatu

| Ingin mengubah | File yang perlu dibaca/diedit |
|---|---|
| Tampilan halaman | `resources/views/...` + `public/css/app.css` |
| Interaksi JS koleksi | `public/js/anime-index.js` + `resources/views/anime/index.blade.php` (ID elemen) |
| Pencarian/impor API | `app/Services/*`, `AnimeController@cariJikan/importJikan`, `resources/views/anime/import.blade.php`, `public/js/anime-import.js` |
| Skema DB | `database/migrations/` + model + `DatabaseSeeder` |
| Aturan akses | `AppServiceProvider` (Gate `kelola-anime`, `kelola-progres`, `kelola-rak`, `kelola-ulasan`), `RoleMiddleware`, `routes/web.php`, `bootstrap/app.php` |
| API JSON | `routes/api.php`, `AnimeApiController`, `AnimeResource`, `UlasanResource` |
| Filter konten dewasa | `JikanService::normalisasi`, `AniListService::normalisasi` (+ `isAdult: false` di query AniList) |
| Katalog umum (dump + impor) | `database/data/anime_katalog.sql`, `app/Console/Commands/ImportAnimeKatalog.php`, `docker/entrypoint.sh` |
| Deploy / environment production | `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `.env.example`, `database/seeders/DatabaseSeeder.php` |
| Test | `tests/Feature/*` (tambah kasus di file sesuai topik) |
