# Anime Vibe - Peta Arsitektur & Alur Aplikasi

Dokumen ini adalah ringkasan isi website `D:\laragon\www\anime-vibe` untuk agent / developer berikutnya. Semua isi ditulis berdasarkan pembacaan kode langsung (bukan asumsi).

Terakhir diverifikasi: 17 Desember 2026, setelah restrukturisasi ke model data ala MyAnimeList (tabel `user_anime`) dan desain ulang UI mengikuti `docs/DESIGN.md`. `php artisan test` lulus 47 test / 171 assertion. Migrasi data lokal dijalankan dengan `php artisan migrate --force` (14.254 anime lama -> 14.228 master + 7 entri `user_anime`; rak dihapus).

---

## 1. Ringkasan Singkat

Aplikasi web **katalog anime bergaya MyAnimeList** (proyek akhir Pemrograman Web Lanjut / PWL).

Prinsip data:
- Tabel **`anime`** = database master bersama (judul, tahun, genre, skor publik, episode, sinopsis, poster, trailer). Tidak ada kolom milik user di tabel ini.
- Tabel **`user_anime`** = daftar pribadi tiap user (status tontonan, `episode_ditonton`, `skor` pribadi, `favorit`, `catatan`). Unik per `(user_id, anime_id)`.
- Tabel **`ulasan`** = review per user per anime (rating, tanggal tonton, komentar, foto hasil tonton).

Fitur inti:
- **Katalog otomatis + cache (tanpa impor manual)**: Home & Catalog memanggil API publik Jikan v4 (MyAnimeList) dengan cadangan AniList GraphQL. Anime musim berjalan (`berjalan()`) di-cache 6 jam, pencarian (`cari()`) di-cache 10 menit. Hasil API otomatis di-upsert ke tabel `anime` master berdasarkan `mal_id`.
- **My List**: user login menambah/mengedit anime dari Catalog lewat modal Add to List (status, episode ditonton, skor pribadi, favorit, catatan), memantau progres lewat bar + stepper AJAX, menandai favorit AJAX, dan menghapus entri dari daftarnya.
- **Auth & role**: register/login/logout, 2 role (`admin`, `user`), middleware `role:admin`, Gate `kelola-anime` (khusus admin) dan `kelola-ulasan` (pemilik ulasan atau admin), halaman 403. Login dibatasi `throttle:10,1`.
- **Ulasan**: tulis (di halaman detail), edit, hapus, upload foto hasil tonton.
- **Master anime (admin)**: CRUD + upload poster + pencarian Jikan untuk mengisi form (`anime-form.js`).
- **REST API sendiri** (read-only): `/api/anime` dan `/api/anime/{id}`.
- **Dump katalog offline**: `database/data/anime_katalog.sql` (14.235 baris master, format baru tanpa kolom personal) diimpor opsional lewat `php artisan anime:import-katalog`.
- **Deploy online** di Railway lewat Docker (`Dockerfile` + `docker/entrypoint.sh` + `railway.json`).

Tampilan: Blade + CSS manual (`public/css/app.css`) mengikuti token di `docs/DESIGN.md` (background #0F0F0F, surface #1A1A1A/#242424, aksen violet #7C3AED, font Bebas Neue untuk display, Bitcount untuk wordmark "AniVibe", Plus Jakarta Sans untuk UI; tanpa border/shadow pada kartu). Layar utama: Home, Catalog, Detail Anime, My List, Modal Add to List, Sign in, Sign up.

---

## 2. Stack & Versi

| Komponen | Keterangan |
|---|---|
| Framework | Laravel 12 (`laravel/framework ^12.0`), PHP `^8.2` |
| HTTP Client | `guzzlehttp/guzzle ^7.9` (dipakai `JikanService`, `AniListService`) |
| Auth/API token | `laravel/sanctum ^4.0` (terpasang, API berjalan tanpa auth) |
| Database | MySQL/MariaDB, database `anime_vibe` (Laragon) |
| Frontend build | `vite` ^4 + `axios` ada di `package.json` tetapi tidak dipakai; CSS/JS manual di `public/css/app.css`, `public/js/*.js`, dirender dengan `asset()` |
| Cache / Session / Storage | `CACHE_STORE=file`, `SESSION_DRIVER=file`, `FILESYSTEM_DISK=public` |
| Deploy | Docker multi-stage (`composer:2` -> `php:8.3-apache`), `docker/entrypoint.sh`, `railway.json` (healthcheck `/up`) |
| Font | Google Fonts: Bebas Neue, Bitcount (300), Plus Jakarta Sans (400-800) dimuat di `layouts/app.blade.php` |

---

## 3. Peta Direktori Penting

```
app/
  Console/Commands/
    ImportAnimeKatalog.php     -> `anime:import-katalog` (impor dump katalog skema baru; skip bila ada baris anime dengan mal_id NULL; --force untuk impor ulang)
  Http/Controllers/
    AnimeController.php        -> home, index (Catalog + auto-sync API), show, myList, CRUD master (admin), tambahKeDaftar, hapusDariDaftar, toggleFavorit, updateProgres, cariJikan
    UlasanController.php       -> store/edit/update/destroy ulasan + foto
    AdminController.php        -> daftar & hapus pengguna (khusus admin), withCount(['ulasan','daftar'])
    Auth/AuthController.php    -> register, login, logout
    Api/AnimeApiController.php -> REST API read-only
  Http/Middleware/RoleMiddleware.php  -> alias middleware "role" (role:admin)
  Http/Resources/
    AnimeResource.php          -> transformasi JSON anime master (tanpa field pribadi)
    UlasanResource.php         -> transformasi JSON ulasan
  Models/
    Anime.php                  -> master anime; hasMany ulasan, hasMany daftar; accessor genre_list; $appends genre_list
    UserAnime.php              -> daftar user; STATUSES, accessor status_badge & progres_persen; belongsTo user/anime
    Ulasan.php                 -> belongsTo anime/user; tanggal_tonton date
    User.php                   -> hasMany ulasan, hasMany daftar; isAdmin()
  Services/
    JikanService.php           -> klien Jikan v4 + normalisasi + cache internal 600 detik
    AniListService.php         -> klien AniList GraphQL + normalisasi ke bentuk Jikan
    AnimeApiService.php        -> orkestrator: cari() (cache api.cari.* 10 menit) + berjalan() (cache api.berjalan.* 6 jam); Jikan dulu, fallback AniList
  Providers/AppServiceProvider.php -> Gate kelola-anime, kelola-ulasan + view pagination

bootstrap/app.php              -> routing web/api + alias middleware "role" + trustProxies('*')

routes/
  web.php                      -> route halaman
  api.php                      -> 2 route API

resources/views/
  layouts/app.blade.php        -> layout utama (head + font, background poster/video, header 72px, footer 4 kolom, alert, @stack scripts)
  layouts/_navbar.blade.php    -> Home, Catalog, My List (auth), Pengguna (admin); guest: Sign in + Sign up; auth: avatar + nama + Keluar
  anime/home.blade.php         -> beranda: hero unggulan (anime musim berjalan) / hero statis, grid "In Season", statistik + Lanjut menonton + Favorit (hanya @auth), CTA Sign up (guest)
  anime/index.blade.php        -> Catalog: pencarian + filter genre/sort + grid kartu poster + tombol + (auth) + modal Add to List
  anime/mylist.blade.php       -> My List: 8 stat card, tab filter status, baris list-card (poster, progres + stepper, status pill, skor, tombol favorit, Edit, Hapus)
  anime/_modal-tambah.blade.php-> modal Add to List (status, episode_ditonton, skor, favorit, catatan)
  anime/show.blade.php         -> detail anime (fakta, sinopsis, trailer, ulasan) + tombol Add to List / Edit My List / Sign in
  anime/import.blade.php       -> DIHAPUS (tidak dipakai; route impor sudah tidak ada; GET /anime/import tidak terdaftar)
  anime/_form.blade.php        -> form master anime (create/edit, admin) + pencarian Jikan
  anime/create.blade.php, edit.blade.php
  ulasan/_form.blade.php, edit.blade.php   (create ulasan di dalam show.blade.php)
  auth/login.blade.php, register.blade.php -> split screen (form kiri, panel visual kanan)
  admin/pengguna.blade.php     -> tabel Nama, Email, Role, My List, Ulasan, Aksi
  errors/403.blade.php
  pagination/simple.blade.php  -> default pagination view
  welcome.blade.php            -> tidak dipakai

public/
  css/app.css                  -> seluruh styling (token DESIGN.md)
  js/add-to-list.js            -> buka/tutup modal Add to List + isi form (status, episode, skor, favorit, catatan)
  js/my-list.js                -> simpan progres AJAX (PATCH /anime/{id}/progres) + toggle favorit AJAX (POST /anime/{id}/favorit)
  js/anime-form.js             -> pencarian Jikan yang mengisi otomatis form create/edit master
  storage -> symlink ke storage/app/public

database/
  migrations/                  -> 10 migrasi aplikasi + 4 bawaan Laravel; migrasi terbaru `2026_12_17_000020_restructure_to_myanimelist.php`
  seeders/DatabaseSeeder.php   -> akun admin (env ADMIN_PASSWORD; kosong = sandi acak) + akun demo (env DEMO_PASSWORD, default 'password'), 4 anime master (mal_id ASLI: 52991, 1, 5114, 33352), entri `user_anime` contoh untuk admin & user
  data/anime_katalog.sql       -> dump katalog 14.235 baris (INSERT IGNORE INTO anime (kolom master) VALUES ...; ~9,8 MB)
  factories/UserFactory.php

docs/                          -> DESIGN.md, design-tokens.json, ARSITEKTUR.md (dokumen ini), erd.*, laporan.*, screenshots/
```

---

## 4. Skema Database

Empat tabel aplikasi (plus tabel bawaan Laravel: `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`). Tabel `rak` sudah dihapus oleh migrasi restrukturisasi.

### users
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string unique | |
| password | string | hashed |
| role | string(20) default `user` | `admin` / `user` |
| timestamps | | |

### anime (database master, publik)
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| mal_id | unsignedInteger nullable unique | ID MyAnimeList (kunci upsert auto-sync). Baris hasil dump lama bisa NULL |
| judul | string(200) | |
| judul_alternatif | string(200) nullable | |
| tahun | unsignedSmallInteger nullable | 1917-2100 |
| genre | string(200) nullable | satu string dipisah koma, mis. `Action, Fantasy` |
| skor | decimal(4,2) nullable | **rating publik** dari Jikan/AniList (bukan skor pribadi user) |
| episode | unsignedSmallInteger nullable | total episode |
| sinopsis | text nullable | |
| poster_url | string(500) nullable | URL eksternal atau hasil upload admin `asset('storage/posters/...')` |
| trailer_youtube_id | string(32) nullable | ID video YouTube saja |
| timestamps | | |

### user_anime (daftar pribadi user, ala MyAnimeList)
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK | |
| user_id | FK -> users.id | `cascadeOnDelete` |
| anime_id | FK -> anime.id | `cascadeOnDelete` |
| status | string(50) default `Belum ditonton` | enum aplikasi: `Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`, `Dibatalkan` |
| episode_ditonton | unsignedSmallInteger nullable | di-clamp ke `anime.episode` saat disimpan |
| skor | decimal(4,2) nullable | **skor pribadi user** 0-10 |
| favorit | boolean default false | |
| catatan | text nullable | catatan pribadi user |
| timestamps | | |
| unique | `(user_id, anime_id)` | satu entri per user per anime |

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
- `User hasMany Ulasan`, `User hasMany UserAnime` (method `daftar()`).
- `Anime hasMany Ulasan`, `Anime hasMany UserAnime` (method `daftar()`); `$appends = ['genre_list']`; accessor `getGenreListAttribute()` memecah kolom `genre`.
- `UserAnime belongsTo User`, `UserAnime belongsTo Anime`; cast `favorit` boolean; `STATUSES`; accessor `getStatusBadgeAttribute()` (`info/success/warning/danger/muted`); accessor `getProgresPersenAttribute()` (0-100 dari `episode_ditonton / anime.episode`).
- `Ulasan belongsTo Anime`, `Ulasan belongsTo User`; `tanggal_tonton` cast date.

Eager loading: `AnimeController::myList` & `home` (`with('anime')` di UserAnime), `AnimeController::show` (`load(['ulasan.user'])`), `AdminController::pengguna` (`withCount(['ulasan','daftar'])`), `AnimeApiController` (`with('ulasan.user')`).

### Migrasi restrukturisasi `2026_12_17_000020_restructure_to_myanimelist.php`
1. Membuat tabel `user_anime`.
2. Memindahkan data pribadi lama: setiap baris `anime` dengan `user_id` terisi -> entri `user_anime` (status, episode_ditonton, skor, favorit, catatan, timestamps).
3. Menggabungkan baris kembar berjudul sama (keeper = baris dengan `mal_id` / id terkecil), memindahkan `user_anime` & `ulasan` ke keeper.
4. Menghapus kolom `user_id`, `rak_id`, `status`, `favorit`, `episode_ditonton`, `catatan` dari `anime` (FK dulu di MySQL), lalu `DROP TABLE rak`.
5. `down()` membuat ulang tabel `rak` + kolom lama (data lama tidak dikembalikan).

---

## 5. Daftar Route Lengkap

### Publik (tanpa login)
| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/` | `home` | `AnimeController@home` -> `anime.home` |
| GET | `/daftar` | `register` | `AuthController@showRegister` |
| POST | `/daftar` | `register.store` | `AuthController@register` |
| GET | `/masuk` | `login` | `AuthController@showLogin` |
| POST | `/masuk` | `login.store` | `AuthController@login` (throttle `10,1`) |
| POST | `/keluar` | `logout` | `AuthController@logout` |
| GET | `/anime` | `anime.index` | `AnimeController@index` (Catalog; auto-sync API + cache) |
| GET | `/anime/{anime}` | `anime.show` | `AnimeController@show` (didaftarkan paling akhir di file) |

### Wajib login (middleware `auth`)
| Method | URI | Name | Handler | Respons |
|---|---|---|---|---|
| GET | `/my-list` | `my-list` | `AnimeController@myList` | view My List |
| GET | `/anime/create` | `anime.create` | `AnimeController@create` | form master (admin-only via Gate di store/edit/update/destroy; halaman create terbuka untuk auth, submit ditolak 403 bila bukan admin) |
| POST | `/anime` | `anime.store` | `AnimeController@store` | redirect `/anime` + flash |
| GET | `/anime/cari-jikan?q=` | `anime.cari-jikan` | `AnimeController@cariJikan` | JSON `{results}` atau 502 `{error}` |
| GET | `/anime/{anime}/edit` | `anime.edit` | `AnimeController@edit` | Gate `kelola-anime` (admin) |
| PUT | `/anime/{anime}` | `anime.update` | `AnimeController@update` | Gate (admin) |
| DELETE | `/anime/{anime}` | `anime.destroy` | `AnimeController@destroy` | Gate (admin) |
| POST | `/anime/{anime}/tambah` | `anime.tambah` | `AnimeController@tambahKeDaftar` | simpan/perbarui `user_anime` (modal), redirect back |
| DELETE | `/anime/{anime}/daftar` | `anime.daftar.hapus` | `AnimeController@hapusDariDaftar` | hapus entri `user_anime` milik user, redirect back |
| POST | `/anime/{anime}/favorit` | `anime.favorit` | `AnimeController@toggleFavorit` | JSON `{favorit}` (buat entri `user_anime` bila belum ada) |
| PATCH | `/anime/{anime}/progres` | `anime.progres` | `AnimeController@updateProgres` | JSON `{episode_ditonton, status}` (auto status) |
| POST | `/anime/{anime}/ulasan` | `ulasan.store` | `UlasanController@store` | redirect detail anime |
| GET | `/ulasan/{ulasan}/edit` | `ulasan.edit` | `UlasanController@edit` | view (Gate `kelola-ulasan`) |
| PUT | `/ulasan/{ulasan}` | `ulasan.update` | `UlasanController@update` | redirect detail |
| DELETE | `/ulasan/{ulasan}` | `ulasan.destroy` | `UlasanController@destroy` | redirect detail |

### Khusus admin (grup `auth` + `role:admin`)
| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/admin/pengguna` | `admin.pengguna` | `AdminController@pengguna` |
| DELETE | `/admin/pengguna/{user}` | `admin.pengguna.hapus` | `AdminController@hapusPengguna` |

### REST API (prefix `/api`, tanpa login)
| Method | URI | Handler | Keterangan |
|---|---|---|---|
| GET | `/api/anime` | `AnimeApiController@index` | JSON `AnimeResource::collection`, paginasi. Query: `q` (judul/judul_alternatif LIKE), `genre` (LIKE `%genre%`), `per_page` (default 20, clamp 1-100). Urut `judul` ASC. |
| GET | `/api/anime/{anime}` | `AnimeApiController@show` | Satu anime + `ulasan.user`; tidak ada -> 404 JSON |

Format item `AnimeResource`: `id, mal_id, judul, judul_alternatif, tahun, genre, genre_list, skor (float|null), episode, sinopsis, poster_url, trailer_youtube_id, ulasan[], created_at`. `UlasanResource`: `id, rating, tanggal_tonton, komentar, foto_hasil_url, pengguna (nama), created_at`.

**Urutan route penting**: `/my-list`, `/anime/create`, `/anime/cari-jikan`, `/anime/{anime}/edit` harus tetap di atas `/anime/{anime}`.

---

## 6. Controller: Perilaku Detail

### AnimeController (`app/Http/Controllers/AnimeController.php`)
- `home(AnimeApiService $api)`: ambil `$inSeason = katalogMusimBerjalan($api)` (lihat Service). `hero` = item pertama `inSeason` (atau null). Jika `auth()->check()`: hitung `stats` dari `UserAnime` milik user (total, selesai, sedang, favorit, episode ditonton, rata-rata skor pribadi) + `lanjut` (status `Sedang ditonton`, `with('anime')`, take 4) + `favoritList` (favorit, `with('anime')`, take 4). Guest tidak menerima variabel personal apa pun.
- `index(Request, AnimeApiService $api)`: Catalog. Bila `config('services.auto_catalog')` true: dengan `q` -> `$api->cari($q)` lalu `simpanKatalog()` (jika API gagal `null`, set `$apiError` untuk pesan ramah); tanpa `q` -> `katalogMusimBerjalan($api)` auto-sync. Query master: filter `q` (LIKE judul/judul_alternatif), `genre` (4 pola LIKE string koma), sort `baru` (default created_at desc), `judul`, `skor`, `tahun`; paginasi 24. `genres` di-cache `anime.genres` 600 detik dari semua genre master. `daftarIds` = anime_id yang sudah ada di `user_anime` user login (untuk status tombol +).
- `show(Anime $anime)`: `load(['ulasan.user'])`; `myEntry` = entri `user_anime` milik user login untuk anime ini (null bagi guest).
- `myList(Request)`: entri `UserAnime` milik user login (`with('anime')`, urut `updated_at` desc, paginasi 18), filter `?status=` (salah satu `UserAnime::STATUSES`), 8 stat: total, sedang, selesai, belum, ditunda, dibatalkan, rata-rata skor pribadi, total episode ditonton.
- `create()`: form master (view `anime.create`, `_form`).
- `store()`: validasi master (`judul` wajib dst.), upload poster ke `posters/` disk public lalu `poster_url = asset('storage/'.$path)`, `Anime::create`, `Cache::forget('anime.genres')`, redirect `/anime` flash sukses.
- `edit/update/destroy`: `Gate::authorize('kelola-anime', $anime)` (hanya admin). Update menghapus file poster lama bila URL diawali `asset('storage/')`, `Cache::forget('anime.genres')`. Destroy menghapus file poster + record (ulasan & user_anime ikut terhapus cascade).
- `tambahKeDaftar(Request, Anime $anime)`: validasi `status` (in STATUSES), `episode_ditonton` 0-10000 nullable, `skor` 0-10 nullable, `favorit` boolean, `catatan` nullable; `UserAnime::firstOrNew(user_id, anime_id)`; clamp episode ke `$anime->episode`; auto status: penuh -> `Selesai`, progres > 0 dari `Belum ditonton` -> `Sedang ditonton`; simpan; redirect back flash sukses.
- `hapusDariDaftar(Request, Anime $anime)`: hapus baris `user_anime` milik user untuk anime tsb; flash sukses/gagal; data master `anime` tidak tersentuh.
- `toggleFavorit(Anime $anime)`: `UserAnime::firstOrNew(user_id, anime_id)`; balik `favorit` (baris baru default status `Belum ditonton`); JSON `{favorit}`.
- `updateProgres(Request, Anime $anime)`: validasi `episode_ditonton` 0-10000 nullable; `firstOrNew`; clamp ke `anime.episode`; `>= episode` -> status `Selesai`; `> 0` dari `Belum ditonton` -> `Sedang ditonton`; JSON `{episode_ditonton, status}`.
- `cariJikan(Request, AnimeApiService $api)`: `q` kosong -> `{results: []}`; `$api->cari($q)` null -> 502 `{error: 'Jikan dan AniList sedang tidak bisa dihubungi. Coba lagi nanti.'}`; sukses `{results}` (dipakai form master `anime-form.js`).
- Privat helper:
  - `katalogMusimBerjalan(AnimeApiService $api)`: jika `auto_catalog` false -> `collect()`; `$api->berjalan(24)`; jika `null` -> 12 anime master dengan skor tertinggi; jika sukses -> `simpanKatalog($items)` lalu kembalikan koleksi model `Anime` sesuai urutan item.
  - `simpanKatalog(array $items)`: upsert otomatis ke `anime` master berdasarkan `mal_id` (`firstOrNew(['mal_id' => ...])`, fill field publik, save hanya jika dirty); `Cache::forget('anime.genres')` bila ada perubahan.
  - `validatedData()`: aturan + pesan Bahasa Indonesia (judul, judul_alternatif, tahun, genre, skor, episode, sinopsis, poster_url, poster_file image mimes jpg/jpeg/png/webp max 2048, trailer_youtube_id regex `^[A-Za-z0-9_-]*$`).

### UlasanController
- `store(Request, Anime $anime)`: rating 1-10 wajib, tanggal opsional, komentar maks 1000, foto jpg/jpeg/png/webp maks 2 MB -> simpan ke `ulasan/` disk public (path relatif). Redirect `anime.show`.
- `edit/update/destroy`: Gate `kelola-ulasan` (pemilik atau admin). Ganti/hapus foto menghapus file lama dari disk `public`.

### AuthController
- `register`: validasi name, email unik, password min 6 + confirmed; role selalu `user`; langsung login.
- `login`: `Auth::attempt` + remember; gagal flash `error`; sukses `session()->regenerate()` -> redirect `intended(route('home'))`.
- `logout`: `Auth::logout`, invalidasi session, regenerate token, redirect home.

### AdminController
- `pengguna`: semua user + `withCount(['ulasan','daftar'])` (My List).
- `hapusPengguna`: tidak boleh hapus diri sendiri (flash error); user dihapus -> `user_anime` & `ulasan` ikut terhapus cascade; data master `anime` tetap.

### AnimeApiController (`app/Http/Controllers/Api/`)
- Read-only, tanpa auth. Query `q`, `genre`, `per_page`; `show` memuat `ulasan.user`.

---

## 7. Service API Eksternal, Auto-Sync & Cache

Konfigurasi di `.env` -> `config/services.php`: `JIKAN_URL` (default `https://api.jikan.moe/v4/`), `JIKAN_TIMEOUT` (10), `ANILIST_URL` (default `https://graphql.anilist.co`), `ANILIST_TIMEOUT` (10), `AUTO_CATALOG` (default `true`).

### JikanService
- `cari($kata)`: cache `jikan.cari.<md5(kata lowercase)>` 600 detik; `GET anime?q=...&limit=8&sfw=true`; `null` bila gagal, `[]` bila kosong, atau array ternormalisasi (maks 8 item).
- `get($path, $query, $attempts=3)`: `http_errors=false`; 429 -> tidur 1 detik lalu ulang; status lain != 200 -> `null`; GuzzleException -> `null` (timeout dari config).
- `normalisasi($m)`: butuh `mal_id > 0` dan judul; genre `Hentai`/`Ecchi` -> `null` (item dibuang); hasil key: `mal_id, judul, judul_alternatif, tahun, skor, episode, genre, sinopsis, poster_url, trailer_youtube_id`.
- `halaman($path, $query, $attempts=4)`: ambil `data` dari endpoint Jikan apa pun (dipakai untuk `seasons/now`).

### AniListService
- GraphQL POST ke `ANILIST_URL`; `FIELDS`: `idMal title{romaji english} seasonYear averageScore episodes genres description coverImage{extraLarge large} trailer{id site}`.
- `cari($kata)`: cache `anilist.cari.<md5>` 600 detik; `Page(perPage: 8, media(search, type: ANIME, isAdult: false, sort: SEARCH_MATCH))`.
- `halamanBerjalan($page, $limit)` & `halamanMusim($tahun, $musim, $page, $limit)`: query `isAdult: false`, `sort: POPULARITY_DESC`.
- `normalisasi($m)`: bentuk output sama dengan Jikan; genre `Hentai`/`Ecchi` -> `null`; skor 0-100 dibagi 10; HTML deskripsi dibersihkan; trailer hanya `site === 'youtube'`; `mal_id = idMal` (boleh null).

### AnimeApiService (pintu masuk controller)
- `cari($kata)`: `Cache::remember('api.cari.'.md5(strtolower($kata)), 10 menit, fn => jikan->cari() ?? anilist->cari())`. Hasil `null` (kedua API gagal) ikut tersimpan di cache 10 menit; `[]` dari Jikan tidak memicu fallback.
- `berjalan($limit = 24)`: `Cache::remember('api.berjalan.'.$limit, 6 jam, fn => halamanBerjalan(1, $limit))` -> Jikan `seasons/now` dulu, fallback AniList `status: RELEASING`.
- `halamanMusim(...)`: Jikan `seasons/{tahun}/{musim}` lalu AniList (belum dipanggil controller).
- Alur otomatis: Home/Catalog -> `AnimeApiService` -> (cache meleset) Guzzle ke Jikan/AniList -> hasil dinormalisasi -> `simpanKatalog` upsert ke tabel `anime` master -> kartu ditampilkan dari model lokal. Tidak ada halaman/tombol impor manual.
- Di test (`phpunit.xml`) `AUTO_CATALOG=false` sehingga test tidak pernah memanggil jaringan; test auto-sync mengaktifkan config dan mem-mock service.

---

## 8. Alur Halaman & Frontend

### Layout (`resources/views/layouts/app.blade.php`)
- `<html lang="id">`, meta color-scheme dark, Google Fonts (Bebas Neue, Bitcount 300, Plus Jakarta Sans), CSS `public/css/app.css`.
- `<body data-jikan-search-url="...">` (dipakai `anime-form.js`).
- Struktur: `.bg` (poster `#bg-poster-img` + `#bg-video` + `.bg-shade`) -> `header.site-header` (brand "AniVibe" + `@include('layouts._navbar')`) -> `<main class="@yield('main-class','page')">` + alert flash `success`/`error` -> `@yield('content')` -> footer 4 kolom + baris legal -> `@stack('scripts')`.
- `_navbar.blade.php`: link aktif dari `request()->routeIs(...)`; `Home`, `Catalog` (aktif di `anime.index`/`anime.show`), `My List` (auth), `Pengguna` (admin); ikon search ke Catalog; auth: avatar inisial + nama + tombol Keluar (form POST); guest: `Sign in` + `Sign up` (primary). Ada `@yield('topbar')` (tidak dipakai view mana pun).

### Home (`/`, `anime/home.blade.php`)
- `hero`: jika ada anime musim berjalan -> `.hero-featured` dengan background poster (`--hero-img`), eyebrow "Sedang tayang", judul Bebas Neue, meta skor/tahun/episode/genre, cuplikan sinopsis, tombol "Lihat detail" (primary) + `My List` (auth) / `Sign in` (guest). Jika tidak ada -> hero statis "Temukan anime berikutnya."
- Section "In Season / Sedang tayang": grid kartu poster (`results-grid`) dengan link ke detail.
- Khusus `@auth`: stat-grid 6 kartu (Total, Sedang ditonton, Selesai, Favorit, Episode ditonton, Skor rata-rata) + panel "Lanjut menonton" & "Favorit" (list-row dari `user_anime`).
- `@guest`: hanya CTA band "Simpan daftarmu sendiri" (Sign up primary, Sign in secondary). **Tidak ada statistik, "Lanjut menonton", atau "Favorit" untuk tamu.**

### Catalog (`/anime`, `anime/index.blade.php`)
- Form GET `#search-form`: input `q` (`#search-input`), filter `genre`, `sort` (`#sort-by`), tombol "Terapkan". Alert error bila API gagal (`$apiError`).
- Judul hasil + total, grid `#results-grid` berisi `article.catalog-card` -> `a.card` (poster + score badge + judul Bebas Neue + tahun). Khusus `@auth`: tombol `+` `.catalog-add[data-add-anime]` (kelas `is-in-list` bila sudah ada di My List) membuka modal Add to List.
- Paginasi memakai `pagination.simple`.

### Detail anime (`/anime/{id}`, `anime/show.blade.php`)
- Header: back ke Catalog, judul, judul alternatif, tombol aksi:
  - `@auth`: "Add to My List" (primary, buka modal) atau "Edit di My List" (primary, buka modal terisi data `$myEntry`).
  - `@guest`: "Sign in untuk Add to My List" -> `/masuk`.
  - `@can('kelola-anime')`: Edit master + Hapus (form DELETE dengan confirm).
- `.detail-card`: poster, fakta (Tahun, Skor publik, Episode; jika `$myEntry`: Statusku badge + Favorit + Progres + Skorku), catatan pribadi (jika ada), chip genre, sinopsis, trailer YouTube.
- Seksi `#ulasan`: jumlah ulasan; `@auth` form tambah di `<details>` memakai `ulasan._form`; daftar ulasan (avatar inisial, nama, badge rating, tanggal, komentar, foto); tombol Edit/Hapus bila `@can('kelola-ulasan', $u)`.
- `@auth` menyertakan `anime._modal-tambah` + `js/add-to-list.js`.

### My List (`/my-list`, `anime/mylist.blade.php`)
- Header + tombol primary "+ Add from Catalog" (ke `/anime`).
- 8 stat card (`.stat-grid-4`): Total, Sedang ditonton, Selesai, Belum ditonton, Ditunda, Dibatalkan, Skor rata-rata, Episode ditonton.
- Tab pill filter status (`?status=...`): Semua + 5 status.
- `.mylist` (`#my-list`): tiap entri `article.list-card[data-id]` berisi poster 54x76, judul (Bebas Neue), meta (tahun, eps, status pill `.status-pill.status-{info|success|warning|danger|muted}`), progress bar (`[data-progress]`) + input `[data-progress-input]` + tombol `[data-progress-save]`, skor pribadi, tombol favorit `[data-fav][aria-pressed]`, tombol Edit (buka modal terisi `data-status/-episode/-skor/-favorit/-catatan`), tombol Hapus (form DELETE `/anime/{id}/daftar` dengan confirm).
- Paginasi 18 per halaman; menyertakan modal Add to List + `js/add-to-list.js` + `js/my-list.js`.

### Modal Add to List (`anime/_modal-tambah.blade.php` + `public/js/add-to-list.js`)
- `#add-modal` (hidden) berisi `form#add-modal-form` (`@csrf`) field: `status` (select 5 status), `episode_ditonton`, `skor`, `favorit` (checkbox), `catatan` (textarea), tombol "Save to List" (primary) + "Cancel".
- JS event delegation: klik `[data-add-anime]` -> isi `form.action = ANIME_BASE + '/{id}/tambah'`, judul modal, field dari `data-*`, buka modal (`hidden=false`, `body.modal-open`); klik `[data-modal-close]`/backdrop/Escape -> tutup.
- Submit diproses `AnimeController@tambahKeDaftar` lalu redirect back + flash.

### Form master anime (`anime/_form.blade.php`, create/edit)
- Blok pencarian Jikan (`#anilist-q`, `#anilist-btn`, `#anilist-results`) -> `js/anime-form.js` memanggil `data-jikan-search-url` dan mengisi judul, judul_alternatif, tahun, skor, episode, genre, poster_url, trailer_youtube_id, sinopsis.
- Field: judul, judul_alternatif, tahun, skor publik, genre, total episode, poster_file (+preview), poster_url, trailer_youtube_id, sinopsis. `enctype="multipart/form-data"`. Dipakai `create.blade.php` (tombol "Save") & `edit.blade.php` ("Update").

### Auth & Admin
- `auth/login.blade.php` (Sign in: email, password, remember; link Sign up) dan `auth/register.blade.php` (Create free account: name, email, password, konfirmasi; link Sign in) memakai `main-class="auth-page"` dengan `.auth-split` (form kiri 640px, panel visual kanan 800px, `#0A0A0A` + gradient violet).
- `admin/pengguna.blade.php`: tabel Nama, Email, Role, My List (`daftar_count`), Ulasan (`ulasan_count`), Aksi (tombol Hapus, kecuali akun sendiri).

### 403
- `errors/403.blade.php` dipakai untuk `abort(403)` dari `RoleMiddleware` maupun `Gate::authorize`.

### JS publik
- `public/js/add-to-list.js` (modal), `public/js/my-list.js` (progres & favorit AJAX di My List), `public/js/anime-form.js` (pencarian Jikan di form master). `anime-index.js` dan `anime-import.js` lama sudah dihapus.
- Elemen dekoratif background poster/trailer bawaan layout tetap ada (`#bg-poster-img`, `#bg-video`), tetapi tidak ada script yang mengisinya saat ini (index lama dihapus); hero beranda memakai background poster lewat CSS `--hero-img`.

---

## 9. Autentikasi & Otorisasi

- Middleware `auth` melindungi My List, form, modal, ulasan, dan admin; tamu diarahkan ke `login` (JSON -> 401).
- `POST /masuk` memakai `throttle:10,1`.
- Middleware alias `role` -> `App\Http\Middleware\RoleMiddleware`; `role:admin` menolak non-admin dengan `abort(403, 'Anda tidak memiliki akses ke halaman ini.')`.
- `bootstrap/app.php`: `$middleware->trustProxies(at: '*')` + registrasi alias `role`.
- Gate di `AppServiceProvider::boot()` (2 Gate):
  - `kelola-anime`: hanya `admin` (untuk master `Anime` — CRUD & upload poster).
  - `kelola-ulasan`: admin ATAU pemilik ulasan.
- Data pribadi (`user_anime`) selalu di-scope `where('user_id', auth()->id())`; tidak ada route yang menerima `user_id` dari input. Setiap user hanya bisa mengubah `user_anime` miliknya sendiri; `anime` master read-only bagi user biasa.
- Tabel akses ringkas:

| Aksi | User biasa | Admin |
|---|---|---|
| Lihat Home, Catalog, detail, API | ya | ya |
| Cari di Catalog (auto-sync API) | ya | ya |
| Tambah/edit/hapus anime di My List sendiri | ya | ya |
| Favorit & progres episode | ya (ke `user_anime` sendiri) | ya |
| Tambah/edit/hapus anime master (`/anime/create`, edit, delete) | tidak (403) | ya |
| Tulis/edit/hapus ulasan | miliknya saja | semua ulasan |
| `/admin/pengguna` + hapus pengguna | tidak (403) | ya |

- Di view: tombol Edit/Hapus master di detail hanya dirender dalam `@can('kelola-anime', $anime)`; tombol Edit/Hapus ulasan dalam `@can('kelola-ulasan', $u)`; bagian personal Home hanya di `@auth`; menu My List & tombol `+` Catalog hanya untuk `@auth`.
- Catatan: halaman `GET /anime/create` dibuka untuk semua user login (hanya form, tidak mengubah data); `POST /anime` memanggil `Gate::authorize('kelola-anime')` sehingga user biasa mendapat 403.

---

## 10. Konfigurasi & Environment

`.env` / `.env.example` (nilai rahasia tidak ditampilkan):
```
APP_NAME="Anime Vibe"
APP_ENV=local
APP_URL=http://localhost
JIKAN_URL=https://api.jikan.moe/v4/
JIKAN_TIMEOUT=10
ANILIST_URL=https://graphql.anilist.co
ANILIST_TIMEOUT=10
AUTO_CATALOG=true          # false = matikan auto-sync API (dipakai juga di phpunit.xml)
DB_CONNECTION=mysql
DB_DATABASE=anime_vibe
CACHE_STORE=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SEED_DEMO=false
ADMIN_PASSWORD=
DEMO_PASSWORD=
```
- `config/services.php` punya key `jikan`, `anilist`, `auto_catalog` (`env('AUTO_CATALOG', true)`).
- `.env` lokal tidak perlu `AUTO_CATALOG` (default true). Di `phpunit.xml` diset `AUTO_CATALOG=false`.
- `AnimeController::hapusPosterLama()` mencocokkan prefix `asset('storage/')`; jika `APP_URL` berubah setelah poster diupload, file lama mungkin tidak terhapus (perilaku kode saat ini).
- Production (Railway) memakai variabel yang sama + `MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD`, `PORT`, `APP_KEY`. `.env` tidak di-commit (repo public).

---

## 11. Data, Seeder, Dump Katalog, Deploy

- `DatabaseSeeder`: `admin@animevibe.test` (role admin, sandi dari `ADMIN_PASSWORD`; kosong = sandi acak 24 karakter + warning) & `user@animevibe.test` (role user, `DEMO_PASSWORD` default `password`), keduanya `updateOrCreate`. Membuat 4 anime master (Sousou no Frieren 52991, Cowboy Bebop 1, Fullmetal Alchemist: Brotherhood 5114, Violet Evergarden 33352) dan entri `user_anime` contoh (admin: Frieren selesai favorit skor 9.2, FMAB belum; user: Cowboy Bebop sedang ditonton 10/26 favorit skor 8.8, Violet Evergarden belum).
- `database/data/anime_katalog.sql` (~9,8 MB): 14.235 baris `INSERT IGNORE INTO anime (mal_id,judul,judul_alternatif,tahun,genre,skor,episode,sinopsis,poster_url,trailer_youtube_id) VALUES (...);` — tanpa kolom personal, tanpa 4 judul yang dibuat seeder. Impor: `php artisan anime:import-katalog` (cek skip: ada baris `anime` dengan `mal_id NULL`; `--force` untuk impor ulang) atau langsung `mysql -u root anime_vibe < database/data/anime_katalog.sql`. Sudah diuji di database bersih: migrate --seed + import -> 14.239 anime, 4 `user_anime`.
- Tanpa dump pun katalog terisi otomatis lewat auto-sync Jikan/AniList (butuh internet). Dump berguna untuk demo offline.
- Data lokal saat dokumen dibuat: 14.240+ anime master (bertambah dari auto-sync), 2 user, 7 `user_anime`, 0 ulasan, tabel `rak` sudah dihapus.

### Deploy Docker & Railway (`Dockerfile`, `docker/entrypoint.sh`, `railway.json`)
- Multi-stage: `composer:2` install `--no-dev`, lalu `php:8.3-apache` + ekstensi `pdo_mysql`, `mbstring`, `curl`; Apache `mpm_prefork`, docroot `/var/www/html/public`.
- `docker/entrypoint.sh`: petakan `MYSQL*` -> `DB_*`; generate `APP_KEY` bila kosong; set port Apache; `migrate --force` retry 10x; seed bila `SEED_DEMO=true`; `anime:import-katalog` (skip bila katalog ada); `storage:link`, cache config/route/view, chown; `exec apache2-foreground`.
- `railway.json`: builder `DOCKERFILE`, healthcheck `/up`, restart on failure (maks 3). Auto-deploy tiap push ke `main`.
- Disarankan volume di `/var/www/html/storage/app/public` agar upload tidak hilang saat redeploy.
- URL production: `https://web-production-0fb21c05.up.railway.app`.
- Catatan: migrasi baru `2026_12_17_000020` berjalan otomatis saat deploy; data lama production akan dipindahkan ke `user_anime` lalu tabel `rak` dihapus.

---

## 12. Test

`php artisan test` (PHPUnit 11; `phpunit.xml`: SQLite `:memory:`, `CACHE_STORE=array`, `AUTO_CATALOG=false`, `SESSION_DRIVER=array`, `FILESYSTEM_DISK=local`). Total **47 test, 171 assertion — semua lulus**.

| File | Isi |
|---|---|
| `tests/Feature/AnimeCrudTest.php` (9) | index katalog, admin tambah anime, validasi judul/skor, admin edit+hapus, upload poster (sukses & bukan gambar), tulis ulasan + foto, validasi rating, detail menampilkan ulasan |
| `tests/Feature/ApiTest.php` (5) | API index 200 + data, show 200, show 404, filter `q`, filter `genre` |
| `tests/Feature/AuthTest.php` (5) | register, validasi email duplikat/password, login+logout, kredensial salah, tamu diarahkan ke login |
| `tests/Feature/BugFixTest.php` (3) | hapus anime menghapus file poster, cache genre diperbarui setelah tambah/edit, phpunit memakai cache array |
| `tests/Feature/JikanTest.php` (9) | normalisasi Jikan, tolak item tanpa mal_id/judul, tolak Hentai/Ecchi, 502 saat API gagal, cari Jikan hasil, fallback AniList, Jikan utama tidak memanggil AniList, normalisasi AniList, tolak item AniList tanpa judul |
| `tests/Feature/RoleTest.php` (7) | admin buka halaman pengguna, user biasa 403, user tidak bisa edit/hapus master, admin bisa, user bisa favorit & progres ke `user_anime`, `/my-list` wajib login, My List hanya milik user |
| `tests/Feature/RombakTest.php` (7) | tamu tidak melihat bagian pribadi beranda, beranda user hanya menampilkan miliknya, modal tambah + hapus My List, progres otomatis Selesai, katalog auto-sync hasil API ke tabel master, pesan ramah saat API gagal, cache `berjalan()` 6 jam |
| `tests/Feature/ExampleTest.php` (1) | GET `/` 200 |
| `tests/Unit/ExampleTest.php` (1) | true is true |

---

## 13. Cara Menjalankan

```bash
php "C:/ProgramData/ComposerSetup/bin/composer.phar" install   # composer di PATH mesin ini rusak
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env (database: anime_vibe)
# isi ADMIN_PASSWORD di .env untuk akun admin lokal
php artisan migrate --seed
# opsional (demo offline): impor 14.235 anime katalog dari dump
php artisan anime:import-katalog
php artisan storage:link
php artisan serve
```
Laragon: `http://anime-vibe.test` — **catatan mesin ini**: Apache Laragon memakai PHP 8.1.10 sedangkan dependency butuh PHP >= 8.2, jadi `anime-vibe.test` menghasilkan 500 `platform_check`. Gunakan `php artisan serve` (PHP CLI 8.x) atau ubah versi PHP Laragon ke 8.2+.
Catatan Windows: `cURL error 60` -> set `curl.cainfo` & `openssl.cafile` di `php.ini`.
Jaringan lokal saat verifikasi: Jikan timeout (10 detik) dari mesin ini, fallback AniList yang berhasil; karena itu `JIKAN_TIMEOUT=10` membuat permintaan pertama bisa ~11 detik, permintaan berikutnya dilayani cache (0,3 detik).

---

## 14. Catatan Penting / Jebakan untuk Agent Berikutnya

1. **Struktur ala MyAnimeList**: kolom personal (`status`, `favorit`, `episode_ditonton`, `skor` pribadi, `catatan`) ada di `user_anime`, BUKAN di `anime`. `anime.skor` = rating publik dari API. Jangan menambah kolom personal ke `anime`.
2. **Genre = string koma** di `anime.genre`, bukan tabel relasi. `genre_list` accessor dipakai view & API.
3. **Cache**: `api.berjalan.<limit>` 6 jam, `api.cari.<md5>` 10 menit, `jikan.cari.*` & `anilist.cari.*` 600 detik, `anime.genres` 600 detik. `Cache::forget('anime.genres')` wajib setiap ada perubahan genre di master (store/update/destroy/simpanKatalog).
4. **`mal_id` unik** di `anime`. Auto-sync upsert berdasarkan `mal_id`; baris dump lama bisa `mal_id NULL` (banyak). Jangan menghapus massal tanpa tahu asal data.
5. **Urutan route**: `/my-list`, `/anime/create`, `/anime/cari-jikan`, `/anime/{anime}/edit` sebelum `/anime/{anime}`.
6. **`AUTO_CATALOG`**: default true; `phpunit.xml` set false agar test tidak memanggil jaringan. Test auto-sync memakai `config(['services.auto_catalog' => true])` + mock `AnimeApiService`.
7. **Helper `firstOrNew`**: `tambahKeDaftar`, `toggleFavorit`, `updateProgres` selalu membuat/memperbarui baris `user_anime` milik user login; baris baru favorit/progres default status `Belum ditonton` (progres > 0 -> `Sedang ditonton`, penuh -> `Selesai`).
8. **Admin vs user**: `kelola-anime` = admin saja. User biasa hanya mengelola `user_anime` & `ulasan` miliknya. `/anime/create` GET tidak di-gate (form saja) tetapi `store/update/destroy` di-gate.
9. **Rak sudah dihapus** (tabel, model, controller, route, view, CSS). Jangan menambah referensi `route('rak.*')`.
10. **Import manual sudah dihapus**: tidak ada route `anime.import`/`anime.import-jikan` dan view `anime.import`. Jangan menambahkannya kembali; alur API->DB berjalan otomatis lewat `index()`/`home()` + `simpanKatalog()`.
11. **Dump katalog** (`database/data/anime_katalog.sql`) memakai skema baru (kolom master saja). `ImportAnimeKatalog` skip bila ada `anime` dengan `mal_id NULL`.
12. **Upload**: poster disimpan absolut (`asset('storage/...')`), foto ulasan relatif di disk `public`. Perbedaan ini disengaja.
13. **API publik tidak pernah dipanggil dari Blade/JS**; pengecualian: poster eksternal & iframe YouTube dimuat browser. `anime-form.js` memanggil endpoint server `anime.cari-jikan`.
14. **Background `.bg`** di layout masih ada elemennya (`#bg-poster-img`, `#bg-video`) tapi tidak ada JS yang mengisinya setelah `anime-index.js` dihapus; hero beranda memakai poster lewat CSS `--hero-img`.
15. `welcome.blade.php` tidak dipakai. `docs/laporan.pdf`/`laporan.html`/`erd.*`/`screenshots/` adalah dokumen laporan lama, bisa tidak cocok dengan UI/struktur sekarang.
16. **Keamanan**: repo public, jangan commit `.env`/sandi/token. `trustProxies(at: '*')` penting di Railway. `ADMIN_PASSWORD` kosong = sandi admin acak; seeder `updateOrCreate` menimpa sandi saat `db:seed` dijalankan ulang.
17. **Filter konten dewasa** ada di `normalisasi()` Jikan & AniList (genre `Hentai`/`Ecchi` -> `null`) + `isAdult: false` di query AniList.
18. **Mesin ini**: Jikan sering timeout; fallback AniList yang menjawab. Jangan panik bila permintaan pencarian pertama ~11 detik (lihat 13).

---

## 15. Scope File Jika Perlu Mengubah Sesuatu

| Ingin mengubah | File yang perlu dibaca/diedit |
|---|---|
| Tampilan halaman | `resources/views/...` + `public/css/app.css` (+ token di `docs/DESIGN.md`) |
| Data/relasi user-anime | `database/migrations/`, `app/Models/Anime.php`, `UserAnime.php`, `User.php`, `AnimeController` (`myList`, `tambahKeDaftar`, `hapusDariDaftar`, `toggleFavorit`, `updateProgres`) |
| Auto-sync & cache API | `app/Services/AnimeApiService.php`, `JikanService.php`, `AniListService.php`, `AnimeController` (`index`, `home`, `katalogMusimBerjalan`, `simpanKatalog`), config `services.auto_catalog` |
| Modal Add to List / JS | `resources/views/anime/_modal-tambah.blade.php`, `public/js/add-to-list.js`, `public/js/my-list.js` |
| Form master anime | `resources/views/anime/_form.blade.php`, `create/edit.blade.php`, `public/js/anime-form.js` |
| Aturan akses | `AppServiceProvider` (Gate `kelola-anime`, `kelola-ulasan`), `RoleMiddleware`, `routes/web.php` |
| API JSON | `routes/api.php`, `AnimeApiController`, `AnimeResource`, `UlasanResource` |
| Katalog offline | `database/data/anime_katalog.sql`, `app/Console/Commands/ImportAnimeKatalog.php`, `docker/entrypoint.sh` |
| Deploy / environment | `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `.env.example`, `DatabaseSeeder` |
| Test | `tests/Feature/*` |
