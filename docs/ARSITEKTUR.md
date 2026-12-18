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
- **Dump katalog offline**: `database/data/anime_katalog.sql` (14.224 baris master, format baru tanpa kolom personal) diimpor opsional lewat `php artisan anime:import-katalog`.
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
    GabungDuplikatAnime.php    -> `anime:gabung-duplikat` (gabung baris anime kembar judul/alt, tepat 1 mal_id, tahun & episode sama; keeper = baris ber-mal_id; pindahkan user_anime/ulasan; --dry-run)
    PerkayaAnimeKatalog.php    -> `anime:perkaya` (isi kolom kosong mal_id/tipe/status_tayang/musim/studio/trailer dari AniList; crawl halaman urut skor lalu search per 10 judul; --limit, --sleep)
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
  js/home.js                   -> hero slider (autoplay 7 dtk + klik indikator) & tab Weekly/Monthly Top Anime
  js/add-to-list.js            -> buka/tutup modal Add to List + isi form (status pill, skor 1-10, stepper episode, toggle favorit, preview anime)
  js/my-list.js                -> simpan progres AJAX (PATCH /anime/{id}/progres) + toggle favorit AJAX (POST /anime/{id}/favorit) + update label status
  js/detail.js                 -> tombol "View all episodes (N)" membuka/menutup daftar episode
  js/auth.js                   -> toggle tampil/sembunyikan password di halaman auth
  js/anime-form.js             -> pencarian Jikan di form master admin yang mengisi otomatis form create/edit
  storage -> symlink ke storage/app/public

database/
  migrations/                  -> 12 migrasi aplikasi + 4 bawaan Laravel; migrasi terbaru `2026_12_17_000022_add_indexes_for_catalog.php`
  seeders/DatabaseSeeder.php   -> akun admin (env ADMIN_PASSWORD; kosong = sandi acak) + akun demo (env DEMO_PASSWORD, default 'password'), 4 anime master (mal_id ASLI: 52991, 1, 5114, 33352), entri `user_anime` contoh untuk admin & user
  data/anime_katalog.sql       -> dump katalog 14.224 baris (INSERT IGNORE INTO anime (kolom master + metadata) VALUES ...; ~10,9 MB)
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
| tipe | string(20) nullable | `TV`, `Movie`, `OVA`, `ONA`, `Special`, `Music` (migrasi `2026_12_17_000021`) |
| status_tayang | string(20) nullable | `Airing`, `Finished`, `Upcoming` |
| musim | string(10) nullable | `winter`, `spring`, `summer`, `fall` |
| studio | string(120) nullable | studio utama dari Jikan/AniList |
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
- `UserAnime belongsTo User`, `UserAnime belongsTo Anime`; cast `favorit` boolean; `STATUSES`; `STATUS_LABELS` (peta label Inggris `Watching/Completed/Planning/On Hold/Dropped`) + `labelUntuk()` / accessor `getStatusLabelAttribute()`; accessor `getStatusBadgeAttribute()` (`info/success/warning/danger/muted`); accessor `getProgresPersenAttribute()` (0-100 dari `episode_ditonton / anime.episode`).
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
| GET | `/anivibe` | `anime.index` | `AnimeController@index` (Catalog; auto-sync API + cache; filter `q, genre, tipe, status_tayang, musim, tahun`, sort `skor` default/`judul`/`tahun`/`baru`) |
| GET | `/anime/{anime}` | `anime.show` | `AnimeController@show` (didaftarkan paling akhir di file) |
| GET | `/privasi` | `privasi` | `HalamanController@privasi` (halaman statis Privacy Policy) |
| GET | `/ketentuan` | `ketentuan` | `HalamanController@ketentuan` (halaman statis Terms of Use) |
| GET | `/lupa-sandi` | `lupa-sandi` | `HalamanController@lupaSandi` (info reset kata sandi via admin) |

### Wajib login (middleware `auth`)
| Method | URI | Name | Handler | Respons |
|---|---|---|---|---|
| GET | `/my-list` | `my-list` | `AnimeController@myList` | view My List |
| GET | `/anime/create` | `anime.create` | `AnimeController@create` | form master (admin-only via Gate di store/edit/update/destroy; halaman create terbuka untuk auth, submit ditolak 403 bila bukan admin) |
| POST | `/anime` | `anime.store` | `AnimeController@store` | redirect `/anivibe` + flash |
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

### REST API (prefix `/api`, tanpa login, read-only, throttle 60/menit per IP)
| Method | URI | Name | Handler | Keterangan |
|---|---|---|---|---|
| GET | `/api/anime` | `api.anime.index` | `AnimeApiController@index` | JSON `AnimeResource::collection`, paginasi. Query: `q` (judul/judul_alternatif LIKE), `genre` (LIKE `%genre%`), `tipe`, `tahun`, `status_tayang`, `per_page` (default 20, clamp 1-100; non-angka -> 20), `page`. Urut `judul` ASC. Relasi `ulasan` tidak dimuat di daftar. |
| GET | `/api/anime/{anime}` | `api.anime.show` | `AnimeApiController@show` | Satu anime + `ulasan.user`; `{anime}` harus angka (`whereNumber`); tidak ada -> 404 JSON `{"message":"Anime tidak ditemukan."}` |

Format item `AnimeResource`: `id, mal_id, judul, judul_alternatif, tahun, tipe, status_tayang, musim, studio, genre, genre_list, skor (float|null), episode, sinopsis, poster_url, trailer_youtube_id, created_at`, plus `ulasan[]` hanya saat relasi dimuat (endpoint detail). `UlasanResource`: `id, rating, tanggal_tonton, komentar, foto_hasil_url, pengguna (nama), created_at`. Detail kontrak & contoh JSON: `docs/API.md`.

**Urutan route penting**: `/my-list`, `/anime/create`, `/anime/cari-jikan`, `/anime/{anime}/edit` harus tetap di atas `/anime/{anime}`.

---

## 6. Controller: Perilaku Detail

### AnimeController (`app/Http/Controllers/AnimeController.php`)
- `home(AnimeApiService $api)`: ambil `$inSeason = katalogMusimBerjalan($api)` (lihat Service). `hero` = item pertama `inSeason`; `heroSlides` = 3 item pertama (slider), `inSeason` = 6 item pertama, `topWeekly` = 8 skor tertinggi, `topMonthly` = 8 terbaru (tahun & skor desc). Jika `auth()->check()`: hitung `stats` dari `UserAnime` milik user (total, selesai, sedang, favorit, episode ditonton, rata-rata skor pribadi) + `lanjut` (status `Sedang ditonton`, `with('anime')`, take 4) + `favoritList` (favorit, `with('anime')`, take 4). Guest tidak menerima variabel personal apa pun.
- `index(Request, AnimeApiService $api)`: Catalog. Bila `config('services.auto_catalog')` true: dengan `q` -> `$api->cari($q)` lalu `simpanKatalog()` (jika API gagal `null`, set `$apiError` untuk pesan ramah); tanpa `q` -> `katalogMusimBerjalan($api)` auto-sync. Query master: filter `q` (LIKE judul/judul_alternatif), `genre` (4 pola LIKE string koma), `tipe`, `status_tayang`, `musim`, `tahun`; sort `skor` (default), `judul`, `tahun`, `baru`; paginasi 24. Pilihan filter (`optsTipe`, `optsStatus`, `optsTahun`, `optsMusim`) dari distinct DB. `genres` di-cache `anime.genres` 600 detik dari semua genre master. `daftarIds` = anime_id yang sudah ada di `user_anime` user login (untuk status tombol +).
- `show(Anime $anime, AnimeApiService $api)`: `load(['ulasan.user'])`; `myEntry` = entri `user_anime` milik user login (null bagi guest); `rank` = posisi skor global (`Anime::where('skor','>',...)->count()+1`); `detail` = `$api->detailTambahan($anime->mal_id, $anime->episode)` bila `auto_catalog` true (karakter + daftar episode, cache 6 jam; gagal total cache 10 menit), selain itu episode dibangkitkan dari `episode`; `related` = 4 anime lain bergenre sama (fallback skor tertinggi).
- `myList(Request)`: entri `UserAnime` milik user login (`with('anime')`), filter `?status=` (salah satu `UserAnime::STATUSES`), pencarian `?q=` (judul anime LIKE), sort `?sort=` (`skor` default, `judul`, `progres`, `baru`), paginasi 18; 8 stat: total, sedang, selesai, belum, ditunda, dibatalkan, rata-rata skor pribadi, total episode ditonton; kirim juga `statusLabels`.
- `create/store`: `Gate::authorize('kelola-anime', new Anime)` (hanya admin, sama seperti edit/update/destroy). `create()` menampilkan form master (view `anime.create`, `_form`). `store()`: validasi master (`judul` wajib dst.), upload poster diproses `App\Support\BerkasPublik::simpan(..., 'posters')` lalu `poster_url = BerkasPublik::url($path)` (= `asset('storage/posters/<hash>.<ext>')`), `Anime::create`, `Cache::forget('anime.genres')`, redirect `/anivibe` flash sukses.
- `edit/update/destroy`: `Gate::authorize('kelola-anime', $anime)` (hanya admin). `update()` menyimpan poster baru dulu, `Anime::update`, lalu `BerkasPublik::hapusUrl($posterLama, 'posters')` (hanya bila URL menunjuk storage aplikasi: host cocok + path `/storage/posters/...`; URL remote tidak disentuh). `Cache::forget('anime.genres')`. `destroy()` memakai `BerkasPublik::hapusUrl()` sebelum menghapus record (ulasan & user_anime ikut terhapus cascade). Helper: `app/Support/BerkasPublik.php`.
- `tambahKeDaftar(Request, Anime $anime)`: validasi `status` (in STATUSES), `episode_ditonton` 0-10000 nullable, `skor` 0-10 nullable, `favorit` boolean, `catatan` nullable; `UserAnime::firstOrNew(user_id, anime_id)`; clamp episode ke `$anime->episode`; auto status: penuh -> `Selesai`, progres > 0 dari `Belum ditonton` -> `Sedang ditonton`; simpan; redirect back flash sukses.
- `hapusDariDaftar(Request, Anime $anime)`: hapus baris `user_anime` milik user untuk anime tsb; flash sukses/gagal; data master `anime` tidak tersentuh.
- `toggleFavorit(Anime $anime)`: `UserAnime::firstOrNew(user_id, anime_id)`; balik `favorit` (baris baru default status `Belum ditonton`); JSON `{favorit}`.
- `updateProgres(Request, Anime $anime)`: validasi `episode_ditonton` 0-10000 nullable; `firstOrNew`; clamp ke `anime.episode`; `>= episode` -> status `Selesai`; `> 0` dari `Belum ditonton` -> `Sedang ditonton`; JSON `{episode_ditonton, status}`.
- `cariJikan(Request, AnimeApiService $api)`: `q` kosong -> `{results: []}`; `$api->cari($q)` null -> 502 `{error: 'Jikan dan AniList sedang tidak bisa dihubungi. Coba lagi nanti.'}`; sukses `{results}` (dipakai form master `anime-form.js`).
- Privat helper:
  - `katalogMusimBerjalan(AnimeApiService $api)`: jika `auto_catalog` false -> `collect()`; `$api->berjalan(24)`; jika `null` -> 12 anime master dengan skor tertinggi; jika sukses -> `simpanKatalog($items)` lalu kembalikan koleksi model `Anime` sesuai urutan item.
  - `simpanKatalog(array $items)`: upsert otomatis ke `anime` master berdasarkan `mal_id`; bila belum ada baris ber-`mal_id` itu, `cariKembarTanpaMalId()` mencari baris `mal_id NULL` dengan judul/alternatif sama (case-insensitive, tahun sama) lalu mengisi `mal_id` di baris itu (tidak membuat baris kembar baru). Fill field publik, save hanya jika dirty; `Cache::forget('anime.genres')` bila ada perubahan.
  - `validatedData()`: aturan + pesan Bahasa Indonesia (judul, judul_alternatif, tahun, genre, skor, episode, sinopsis, poster_url, poster_file image mimes jpg/jpeg/png/webp max 2048, trailer_youtube_id regex `^[A-Za-z0-9_-]*$`).

### UlasanController
- `store(Request, Anime $anime)`: rating 1-10 wajib, tanggal opsional, komentar maks 1000, foto `file`+`image`+mimes jpg/jpeg/png/webp maks 2 MB (0 byte ditolak) -> simpan ke `ulasan/` disk public via `BerkasPublik::simpan()` (path relatif). Redirect `anime.show`.
- `edit/update/destroy`: Gate `kelola-ulasan` (pemilik atau admin). `update()` menyimpan foto baru dulu, update model, lalu `BerkasPublik::hapusPath($fotoLama, 'ulasan')`; `destroy()` memakai helper yang sama.

### AuthController
- `register`: validasi name, email unik, password min 8 + confirmed; role selalu `user`; langsung login.
- `login`: `Auth::attempt` + remember; gagal flash `error`; sukses `session()->regenerate()` -> redirect `intended(route('home'))`.
- `logout`: `Auth::logout`, invalidasi session, regenerate token, redirect home.

### AdminController
- `pengguna`: semua user + `withCount(['ulasan','daftar'])` (My List).
- `hapusPengguna`: tidak boleh hapus diri sendiri (flash error); user dihapus -> `user_anime` & `ulasan` ikut terhapus cascade; data master `anime` tetap.

### AnimeApiController (`app/Http/Controllers/Api/`)
- Read-only, tanpa auth, di bawah middleware `throttle:60,1` (60 req/menit per IP; lewat batas -> 429 JSON + `Retry-After`).
- `index`: query `q`, `genre`, `tipe`, `tahun`, `status_tayang`, `per_page` (clamp 1-100, non-angka -> 20); tidak eager-load `ulasan` sehingga item daftar tanpa relasi itu.
- `show(int|string $anime)`: `Anime::with(['ulasan.user'])->find($anime)`; null -> `{"message":"Anime tidak ditemukan."}` 404. Route memakai `whereNumber('anime')`.

---

## 7. Service API Eksternal, Auto-Sync & Cache

Konfigurasi di `.env` -> `config/services.php`: `JIKAN_URL` (default `https://api.jikan.moe/v4/`), `JIKAN_TIMEOUT` (5), `ANILIST_URL` (default `https://graphql.anilist.co`), `ANILIST_TIMEOUT` (10), `ANILIST_FALLBACK` (default `true`; `false` = hanya Jikan, AniList tidak dipanggil sama sekali), `AUTO_CATALOG` (default `true`).

### JikanService
- `cari($kata)`: cache `jikan.cari.<md5(kata lowercase)>` 600 detik; `GET anime?q=...&limit=8&sfw=true`; `null` bila gagal, `[]` bila kosong, atau array ternormalisasi (maks 8 item).
- `get($path, $query, $attempts=3, $timeout=null)`: `http_errors=false`; 429 -> tidur 1 detik lalu ulang; status lain != 200 -> `null`; GuzzleException -> `null` (timeout dari config atau argumen).
- `normalisasi($m)`: butuh `mal_id > 0` dan judul; genre `Hentai`/`Ecchi` -> `null` (item dibuang); hasil key: `mal_id, judul, judul_alternatif, tahun, tipe, status_tayang, musim, studio, skor, episode, genre, sinopsis, poster_url, trailer_youtube_id`.
- `halaman($path, $query, $attempts=4)`: ambil `data` dari endpoint Jikan apa pun (dipakai untuk `seasons/now`).
- `halamanCepat($path, $query=[])`: satu percobaan dengan timeout 4 detik untuk data pelengkap detail (`anime/{id}/characters`, `anime/{id}/episodes`).

### AniListService
- GraphQL POST ke `ANILIST_URL`; `FIELDS`: `idMal title{romaji english} seasonYear season format status averageScore episodes genres studios{nodes{name}} description coverImage{extraLarge large} trailer{id site}`.
- `detail($idMal)`: query `Media(idMal){ characters(sort: [ROLE, RELEVANCE], perPage: 6) ... image{medium} streamingEpisodes{title} episodes }` -> `{characters: [{nama, peran, foto}], episodes}` (cadangan bila Jikan gagal).
- `queryMedia($query, $variables)`: POST GraphQL khusus objek `data.Media` (timeout 4).
- `cari($kata)`: cache `anilist.cari.<md5>` 600 detik; `Page(perPage: 8, media(search, type: ANIME, isAdult: false, sort: SEARCH_MATCH))`.
- `cariBanyak($judul)`: satu request berisi maks 10 alias `Media(search:...)`; hasil array sejajar index; dipakai `anime:perkaya`.
- `halamanPopuler($page, $limit = 50, $sort = 'POPULARITY_DESC')`: `Page(perPage: 50, media(type: ANIME, isAdult: false, sort: ...))`, 1 request = 1 poin kuota AniList (vs 1 poin per judul untuk search).
- `post($query, $variables, $timeout = null)`: kirim GraphQL; bila 429 tunggu `Retry-After` (maks 60 dtk) lalu coba sekali lagi.
- `halamanBerjalan($page, $limit)` & `halamanMusim($tahun, $musim, $page, $limit)`: query `isAdult: false`, `sort: POPULARITY_DESC`.
- `normalisasi($m)`: bentuk output sama dengan Jikan; genre `Hentai`/`Ecchi` -> `null`; skor 0-100 dibagi 10; HTML deskripsi dibersihkan; trailer hanya `site === 'youtube'`; `mal_id = idMal` (boleh null); `tipe` dari `format`, `status_tayang` dari `status`, `musim` dari `season`, `studio` dari `studios.nodes[0].name`.

### AnimeApiService (pintu masuk controller)
- `cari($kata)`: `ingat('api.cari.'.md5(strtolower($kata)), 10 menit, fn => jikan->cari() ?? anilist->cari())`. `[]` dari Jikan tidak memicu fallback.
- `berjalan($limit = 24)`: `ingat('api.berjalan.'.$limit, 6 jam, fn => halamanBerjalan(1, $limit))` -> Jikan `seasons/now` dulu, fallback AniList `status: RELEASING`.
- `ingat($key, $ttl, $ambil)`: hasil sukses di-cache sesuai `$ttl`; hasil `null` (kedua API gagal) disimpan sebagai `false` selama **60 detik** supaya request berikutnya tidak menunggu timeout lagi.
- `detailTambahan(?int $malId, ?int $totalEpisode)`: cache `api.detail.v2.{malId}.{totalEpisode}` 6 jam (10 menit bila gagal total). Alur: Jikan `anime/{id}/characters` + `anime/{id}/episodes` (timeout 4 dtk; bila panggilan pertama gagal langsung ke AniList) -> fallback AniList `detail()` -> bila masih kosong bangkitkan episode `Episode N` dari `$totalEpisode` (maks 60). Hasil `['characters' => [{nama, peran, foto}], 'episodes' => [{nomor, judul, tanggal}]]`; `foto` = URL gambar karakter (Jikan `character.images.jpg.image_url` / AniList `image.medium`), dipakai sebagai isi lingkaran avatar Characters di halaman detail (fallback inisial bila kosong).
- `halamanMusim(...)`: Jikan `seasons/{tahun}/{musim}` lalu AniList (belum dipanggil controller).
- Alur otomatis: Home/Catalog -> `AnimeApiService` -> (cache meleset) Guzzle ke Jikan/AniList -> hasil dinormalisasi -> `simpanKatalog` upsert ke tabel `anime` master -> kartu ditampilkan dari model lokal. Tidak ada halaman/tombol impor manual.
- Di test (`phpunit.xml`) `AUTO_CATALOG=false` sehingga test tidak pernah memanggil jaringan; test auto-sync mengaktifkan config dan mem-mock service.
- `ANILIST_FALLBACK=false` mematikan seluruh panggilan AniList (`bolehFallbackAnilist()` di `AnimeApiService`); pesan gagal menjadi "Jikan sedang tidak bisa dihubungi. Coba lagi nanti." (sebelumnya menyebut Jikan dan AniList).

---

## 8. Alur Halaman & Frontend

### Layout (`resources/views/layouts/app.blade.php`)
- `<html lang="id">`, meta csrf, Google Fonts (Bebas Neue, Bitcount 300, Plus Jakarta Sans), CSS `public/css/app.css`.
- `<body class="@yield('body-class')" data-jikan-search-url="...">` (dipakai `anime-form.js`).
- Halaman auth memakai `@section('auth-layout','1')` sehingga header/footer tidak dirender (`@hasSection('auth-layout')`).
- Struktur normal: `header.site-header` (`@include('layouts._navbar')`) -> `main.site-main` -> `@yield('content')` -> `footer.site-footer` (4 kolom: Browse, Genres, Season {{ tahun }}, Formats + baris legal Powered by Jikan API / Privacy Policy / Terms of Use) -> `@if(auth) @include('anime._modal-tambah')` -> `@include('layouts._toast')` -> `@stack('scripts')`.
- Flash message `success`/`sukses`/`error` dirender sebagai toast mengambang di kanan atas (`layouts/_toast.blade.php` + `public/js/toast.js`): tidak mendorong konten, otomatis hilang setelah 4 dtk (sukses) / 5 dtk (error), bisa ditutup manual, berhenti sementara saat hover, animasi masuk/keluar `toastIn`/`toastOut`. Halaman auth tetap memakai alert inline untuk error validasi.
- Animasi (ui-ux-pro-max): token `--ease-out`, `--dur-fast/med/reveal`; scroll reveal `[data-reveal]` (opacity + translateY 12px, 400ms) lewat `public/js/motion.js` dengan `IntersectionObserver`, aktif hanya jika `<html class="js">` (inline script di head) sehingga konten tetap tampil tanpa JS; stagger hero content 40-240ms; animasi modal, dropdown, card hover lift, tombol `:active`; semua dimatikan otomatis saat `prefers-reduced-motion: reduce`.
- `_navbar.blade.php`: brand Bitcount "AniVibe", link `Popular` (`/anivibe`), `Seasonal` (`/anivibe?musim=<musim berjalan>`), `Upcoming` (`/anivibe?status_tayang=Upcoming`), `Top Airing` (`/anivibe?status_tayang=Airing`), `My List` (auth, aktif di `my-list`); search input 220x40 ke `anime.index?q=`; auth: divider + `.user-chip` (avatar inisial + nama + chevron) dengan dropdown gelap (radius 12, item 13px hover surface-hover, separator sebelum Sign out berwarna danger); guest: `Sign in` + `Sign up` (primary kecil).

### Home (`/`, `anime/home.blade.php`)
- **Hero slider** `[data-hero]`: maks 3 slide `[data-slide]` (dari `$heroSlides`), backdrop = thumbnail YouTube `maxresdefault` (bila `trailer_youtube_id` ada; fallback ke poster via `home.js`) atau poster tajam di sisi kanan (`.is-poster`, `background-size: auto 112%`, tanpa blur) + gradien kiri/bawah, eyebrow `IN SEASON` + skor, judul Bebas Neue, judul alternatif, meta studio · tahun · episodes · tipe, chip genre, sinopsis (clamp 3 baris), tombol `Add to My List` (auth buka modal, guest ke login) + `View Detail`. Indikator bar `[data-bar]` (aktif 28px accent) -> `public/js/home.js` rotasi 7 detik & klik bar. Bila tidak ada data: hero statis "AniVibe".
- **In Season**: section-title "In Season" + link "View all" -> grid 6 kartu `anime/_card` (poster 193x270 rasio, scrim, format badge kanan atas, score badge kiri bawah, judul 2 baris, meta `tahun · N eps`). Bila anime tidak punya poster (atau gambar gagal dimuat, `onerror="this.remove()"`), tampil `.poster-fallback`: kotak gradien warna deterministik dari `placeholder_hue` (crc32 judul) + huruf awal `initial` Bebas Neue + pola titik halus, dipakai juga di top anime, mini poster, My List, detail, dan modal.
- **Top Anime**: section-title + tab `Weekly` / `Monthly` (`[data-top-tabs]`, `[data-top-panel]`, default weekly) -> 2 kolom berisi 8 baris ranking (`01`..`08`, poster 44x60, judul, meta `tipe · tahun · eps`, kotak skor). Data: `topWeekly` (skor desc), `topMonthly` (tahun desc lalu skor).
- Khusus `@auth`: section `My List` berisi stat-strip 6 sel (TOTAL/WATCHING/COMPLETED/FAVORITES/EPISODES/MEAN SCORE) + panel "Lanjut menonton" & "Favorit" (`mini-row` dari `user_anime`, memakai `with('anime')`).
- `@guest`: hanya CTA card "COMPLETELY FREE" — "Track your progress, / organize your anime list" + tombol `Create free account` & `Sign in`. **Tidak ada statistik, "Lanjut menonton", atau "Favorit" untuk tamu.**

### Catalog (`/anivibe`, `anime/index.blade.php`)
- Breadcrumb Home / Most Popular (atau Search results), judul `.page-title` ("Most Popular" atau "Search results" saat `q`), subjudul, alert `$apiError` bila API gagal.
- Form GET `.catalog-toolbar`: pill `All` (reset, aktif bila tanpa filter) + 5 dropdown kustom `<details class="dropdown pill-dropdown">` (`Genre`, `Type`, `Status`, `Season`, `Year`; trigger pill 38px sesuai Figma, menu gelap surface #1A1A1A border radius 10, item link mempertahankan filter lain lewat query string, item terpilih ditandai `.is-selected`, scroll maks 300px) + kanan: dropdown sort 220x42 (`Sort: Popularity`=`skor` default, Title, Year, Newest) + form search box 240x42 (hidden input mempertahankan filter aktif). Semua filter memakai query string sehingga bisa di-bookmark. `public/js/dropdown.js` menutup dropdown saat klik di luar / Escape dan hanya satu menu terbuka.
- Baris hasil: "Showing X–Y of Z anime" + "Updated from Jikan". Grid 6 kolom `.catalog-card` berisi kartu `_card`; `@auth` tombol bulat `+` `.catalog-add[data-add-anime]` (`.is-in-list` bila sudah di My List). Empty state + paginasi `pagination.simple` (tombol 42x42, aktif accent).

### Detail anime (`/anime/{id}`, `anime/show.blade.php`)
- Banner `.detail-banner` (min-540px): backdrop poster blur + gradien kiri/bawah; poster 200px; badge `#N RANKING`, tipe (uppercase), status tayang (AIRING/FINISHED/UPCOMING); judul Bebas Neue, judul alternatif; meta skor `x / 10`, studio, tahun, `N episodes`; chip genre; tombol aksi:
  - `@auth`: `Add to My List` / `Edit in My List` (buka modal, terisi `$myEntry`).
  - `@guest`: `Add to My List` -> `/masuk`.
  - `Watch Trailer` (anchor `#trailer`) hanya bila `trailer_youtube_id` ada; `@can('kelola-anime', $anime)` Edit + Delete master.
- Seksi: **Synopsis**; **Characters** (6 kartu dengan avatar bulat 38px berisi foto karakter `foto` + fallback inisial, nama + Main/Supporting, muncul bila data tersedia); **Episodes** (daftar `episode-row`: nomor Bebas Neue, judul + tanggal, tombol play bulat; hanya 6 pertama tampil, tombol `View all episodes (N)` -> `js/detail.js` toggle `.is-expanded` / "Show less"); **Trailer** (iframe YouTube `#trailer`); **Catatan** (bila `$myEntry->catatan` ada); **Ulasan** (`#ulasan`: form `@auth` rating 1-10 + `komentar` untuk `ulasan.store`, daftar ulasan + hapus `@can('kelola-ulasan', $u)`); **Related Anime** (4 kartu genre sama).
- `@auth` menyertakan `anime._modal-tambah` + `js/add-to-list.js`; `js/detail.js` untuk toggle episode.

### My List (`/my-list`, `anime/mylist.blade.php`)
- Breadcrumb Home / My List; header judul + subjudul "Track everything you watch, your scores, and your progress." + tombol primary `Add Anime` (ke `/anivibe`).
- 8 stat card `.ml-stat` (Bebas Neue 32): TOTAL, WATCHING, COMPLETED, PLANNING, ON HOLD, DROPPED, MEAN SCORE, EPISODES.
- Toolbar `.ml-toolbar`: tab status berbahasa Inggris (All, Watching, Completed, Planning, On Hold, Dropped; link `?status=`, nilai DB tetap Bahasa Indonesia ditambah `?q` & `?sort`), kanan: form search `?q=` (210x42) + dropdown sort kustom 170x42 (`Sort: Score` default, Title, Progress, Updated).
- Baris `.ml-row` (1280x100 di 1440): poster 54x76; judul Bebas Neue 20 + meta `TIPE · TAHUN · EPS`; kolom progres 230px (label EPISODES, `x / total`, bar 4px, stepper `-`/`+` 24px + teks "Update progress"); tombol status pill 150x36 (dot warna + label Inggris + chevron; buka modal edit); skor pribadi (bintang + angka); tombol favorit `[data-fav]` + tombol hapus (form DELETE `anime.daftar.hapus` dengan confirm).
- Stepper & favorit AJAX lewat `js/my-list.js` (PATCH `anime.progres` debounce 250ms, POST `anime.favorit`); label status disuntik dari `window.MY_LIST_LABELS`.
- Catatan bawah: "Showing X–Y of Z anime in your list". Paginasi 18 per halaman. Modal Add to List + `js/add-to-list.js` + `js/my-list.js`.

### Modal Add to List (`anime/_modal-tambah.blade.php` + `public/js/add-to-list.js`)
- `#add-modal[data-base="{{ url('/anime') }}"]` dengan `form#add-modal-form` (`@csrf`):
  - Header: judul `Add to My List` (jadi `Edit My List` saat membuka entri yang sudah ada) + tombol tutup.
  - Preview anime: poster 56x80 + judul Bebas Neue + meta `TIPE · TAHUN · N EPS` (diisi dari `data-*` trigger).
  - `STATUS`: 5 pill radio (Watching, Completed, Planning, On Hold, Dropped; value DB `Sedang ditonton`, `Selesai`, `Belum ditonton`, `Ditunda`, `Dibatalkan`; default `Sedang ditonton`).
  - `YOUR SCORE`: 10 tombol angka 1-10 (grid 10 kolom, `input[name=skor]` hidden; klik tombol aktif lagi untuk mengosongkan).
  - `EPISODES WATCHED`: stepper `-`/`+` 44px + input number 110x44 + teks `/ N episodes`.
  - `FAVORITE`: toggle switch `input[name=favorit]` + subteks "Mark as favorite".
  - Tombol `Cancel` + `Save to List`; submit biasa ke `anime.tambah` lalu redirect back + flash.
- JS event delegation: klik `[data-add-anime]` -> isi `form.action`, judul, preview, status, skor, episode, favorit dari atribut `data-*`; buka modal (`hidden=false`, `body.modal-open`); `[data-modal-close]`/backdrop/Escape menutup; clamp episode ke total.

### Form master anime (`anime/_form.blade.php`, create/edit)
- Blok pencarian Jikan (`#anilist-q`, `#anilist-btn`, `#anilist-results`) -> `js/anime-form.js` memanggil `data-jikan-search-url` dan mengisi judul, judul_alternatif, tahun, tipe, status_tayang, musim, studio, skor, episode, genre, poster_url, trailer_youtube_id, sinopsis.
- Field: judul, judul_alternatif, tahun, skor publik, tipe (select), status_tayang (select), musim (select), studio, genre, total episode, poster_file (+preview), poster_url, trailer_youtube_id, sinopsis. `enctype="multipart/form-data"`. Dipakai `create.blade.php` (Simpan) & `edit.blade.php` (Simpan Perubahan).

### Auth & Admin
- `auth/login.blade.php` (Sign in: heading "Welcome back", email + password dengan ikon dan tombol mata, Remember me, link Forgot password? ke `/lupa-sandi`, tombol Sign in, footer "Don't have an account? Sign up") dan `auth/register.blade.php` (heading "Create account", Full name, Email, Password "Minimum 8 characters" + confirm, checkbox Terms of Use/Privacy Policy, tombol Create account, footer "Already have an account? Sign in").
- Keduanya memakai `auth-layout` + `.auth-screen` grid 640/800: panel kiri (brand, form max 480px vertikal center, copyright) dan `.auth-visual` (#0A0A0A) dengan 6 poster DB (posisi persen sesuai Figma: kiri 7.625%/36.875%/66.125%, atas 8.594%/39.258%/41.992%, ukuran 26.25%, rasio 5:7), kutipan + statistik nyata (`totalAnime`, `totalGenre`, 100% FREE) di kiri bawah. `js/auth.js` toggle tampil/sembunyikan password.
- `admin/pengguna.blade.php`: tabel Nama, Email, Role, My List (`daftar_count`), Ulasan (`ulasan_count`), Aksi (tombol Hapus, kecuali akun sendiri).
- Halaman statis via `HalamanController`: `/privasi` (Privacy Policy), `/ketentuan` (Terms of Use), `/lupa-sandi` (info reset sandi lewat admin).

### 403
- `errors/403.blade.php` dipakai untuk `abort(403)` dari `RoleMiddleware` maupun `Gate::authorize`.

### JS publik
- `public/js/dropdown.js` (tutup dropdown katalog/user menu saat klik luar/Escape, satu menu terbuka), `public/js/motion.js` (scroll reveal `[data-reveal]` + stagger grup `[data-reveal-group]`, hormati reduced motion), `public/js/toast.js` (auto-dismiss toast flash + tombol tutup + pause saat hover), `public/js/home.js` (hero slider + tab Top Anime), `public/js/add-to-list.js` (modal), `public/js/my-list.js` (progres & favorit AJAX di My List), `public/js/detail.js` (toggle daftar episode), `public/js/auth.js` (toggle password), `public/js/anime-form.js` (pencarian Jikan di form master). `anime-index.js` dan `anime-import.js` lama sudah dihapus.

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
- Catatan: `GET /anime/create` dan `POST /anime` memanggil `Gate::authorize('kelola-anime')`, jadi user biasa dan tamu mendapat 403/redirect.

---

## 10. Konfigurasi & Environment

`.env` / `.env.example` (nilai rahasia tidak ditampilkan):
```
APP_NAME="Anime Vibe"
APP_ENV=local
APP_URL=http://localhost
JIKAN_URL=https://api.jikan.moe/v4/
JIKAN_TIMEOUT=5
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
- `App\Support\BerkasPublik` (pengganti `AnimeController::hapusPosterLama()` lama): penghapusan hanya menyentuh file di folder `posters/` atau `ulasan/` yang URL/path-nya milik storage aplikasi (host cocok dengan `APP_URL`/host request); URL remote dan path traversal diabaikan.
- Production (Railway) memakai variabel yang sama + `MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD`, `PORT`, `APP_KEY`. `.env` tidak di-commit (repo public).

---

## 11. Data, Seeder, Dump Katalog, Deploy

- `DatabaseSeeder`: `admin@animevibe.test` (role admin, sandi dari `ADMIN_PASSWORD`; kosong = sandi acak 24 karakter + warning) & `user@animevibe.test` (role user, `DEMO_PASSWORD` default `password`), keduanya `updateOrCreate`. Membuat 4 anime master (Sousou no Frieren 52991, Cowboy Bebop 1, Fullmetal Alchemist: Brotherhood 5114, Violet Evergarden 33352) dan entri `user_anime` contoh (admin: Frieren selesai favorit skor 9.2, FMAB belum; user: Cowboy Bebop sedang ditonton 10/26 favorit skor 8.8, Violet Evergarden belum).
- `database/data/anime_katalog.sql` (~10,9 MB): 14.224 baris `INSERT IGNORE INTO anime (mal_id,judul,judul_alternatif,tahun,tipe,status_tayang,musim,studio,genre,skor,episode,sinopsis,poster_url,trailer_youtube_id) VALUES (...);` — tanpa kolom personal, tanpa 4 judul yang dibuat seeder. Impor: `php artisan anime:import-katalog` (cek skip: ada baris `anime` dengan `mal_id NULL`; `--force` untuk impor ulang) atau langsung `mysql -u root anime_vibe < database/data/anime_katalog.sql`. Sudah diuji di database bersih: migrate --seed + import -> 14.228 anime, 0 judul kembar, 0 mal_id/kembar, 1.107 ber-`tipe`, 4 `user_anime`.
- Tanpa dump pun katalog terisi otomatis lewat auto-sync Jikan/AniList (butuh internet). Dump berguna untuk demo offline.
- Data lokal saat dokumen dibuat: 14.228 anime master (bertambah dari auto-sync; 14 baris duplikat digabung lewat `anime:gabung-duplikat`; 1.056 ber-`mal_id`, 1.107 ber-metadata hasil `anime:perkaya`), 2 user, 7 `user_anime`, 0 ulasan, tabel `rak` sudah dihapus.

### Deploy Docker & Railway (`Dockerfile`, `docker/entrypoint.sh`, `railway.json`)
- Multi-stage: `composer:2` install `--no-dev`, lalu `php:8.3-apache` + ekstensi `pdo_mysql`, `mbstring`, `curl`; Apache `mpm_prefork`, docroot `/var/www/html/public`.
- `docker/entrypoint.sh`: petakan `MYSQL*` -> `DB_*`; wajibkan `APP_KEY` dari Railway Variables (exit 1 bila kosong, tidak generate ulang); set port Apache; `migrate --force` retry 10x; `storage:link --force`; cache config/route/view; chown; `exec apache2-foreground`. Tidak ada seeder demo otomatis, `anime:import-katalog`, atau `migrate:fresh`. Volume disarankan di `/var/www/html/storage/app/public`. Panduan lengkap: `docs/DEPLOY_RAILWAY.md`.
- `railway.json`: builder `DOCKERFILE`, healthcheck `/up`, restart on failure (maks 3). Auto-deploy tiap push ke `main`.
- Disarankan volume di `/var/www/html/storage/app/public` agar upload tidak hilang saat redeploy.
- URL production: `https://anivibe.up.railway.app`.
- Catatan: migrasi baru `2026_12_17_000020` berjalan otomatis saat deploy; data lama production akan dipindahkan ke `user_anime` lalu tabel `rak` dihapus.

---

## 12. Test

`php artisan test` (PHPUnit 11; `phpunit.xml`: SQLite `:memory:`, `CACHE_STORE=array`, `AUTO_CATALOG=false`, `SESSION_DRIVER=array`, `FILESYSTEM_DISK=local`). Total **110 test, 652 assertion — semua lulus**. CI: `.github/workflows/ci.yml` job `tests` + `lint` (Pint file bagian E).

| File | Isi |
|---|---|
| `tests/Feature/FigmaDesainTest.php` (8) | komponen Home Figma (hero slider, In Season, Top Anime, CTA, footer), filter + urutan katalog, detail (Episodes/Related), My List label Inggris + filter q/status, `detailTambahan` Jikan/AniList/generate + cache, normalisasi metadata baru, halaman statis + auth baru + field resource API baru |
| `tests/Feature/AnimeCrudTest.php` (9) | index katalog, admin tambah anime, validasi judul/skor, admin edit+hapus, upload poster (sukses & bukan gambar), tulis ulasan + foto, validasi rating, detail menampilkan ulasan |
| `tests/Feature/ApiTest.php` (12) | API index 200 + data, show 200, show 404 pesan Indonesia, id bukan angka 404, filter `q`, filter `genre`, hasil kosong 200, pagination meta/links, clamp `per_page` (1-100, non-angka default 20), index tanpa `ulasan` & tanpa field sensitif, detail dengan ulasan + `foto_hasil_url` tanpa field sensitif, throttle 60/menit -> 429 |
| `tests/Feature/UploadBerkasTest.php` (11) | upload poster (nama hash 40 char, disk public, WebP, terlalu besar, file kosong), tipe salah, ganti poster menghapus file lama, URL remote tidak dihapus, hapus anime URL remote, tamu/user biasa 403, ganti & hapus foto ulasan, foto terlalu besar/tipe salah |
| `tests/Unit/BerkasPublikTest.php` (3) | parsing URL storage aplikasi, tolak host remote/folder lain/traversal, validasi path (backslash, folder salah) |
| `tests/Feature/AuthTest.php` (7) | register, validasi email duplikat/password, login+logout, kredensial salah, tamu diarahkan ke login, error validasi & split layout halaman auth, pesan kredensial salah di login |
| `tests/Feature/BugFixTest.php` (3) | hapus anime menghapus file poster, cache genre diperbarui setelah tambah/edit, phpunit memakai cache array |
| `tests/Feature/JikanTest.php` (9) | normalisasi Jikan, tolak item tanpa mal_id/judul, tolak Hentai/Ecchi, 502 saat API gagal, cari Jikan hasil, fallback AniList, Jikan utama tidak memanggil AniList, normalisasi AniList, tolak item AniList tanpa judul |
| `tests/Feature/RoleTest.php` (7) | admin buka halaman pengguna, user biasa 403, user tidak bisa edit/hapus master, admin bisa, user bisa favorit & progres ke `user_anime`, `/my-list` wajib login, My List hanya milik user |
| `tests/Feature/RombakTest.php` (7) | tamu tidak melihat bagian pribadi beranda, beranda user hanya menampilkan miliknya, modal tambah + hapus My List, progres otomatis Selesai, katalog auto-sync hasil API ke tabel master, pesan ramah saat API gagal, cache `berjalan()` 6 jam |
| `tests/Feature/ExampleTest.php` (1) | GET `/` 200 |
| `tests/Feature/PerkayaKatalogTest.php` (6) | command `anime:perkaya` isi metadata dari AniList, tidak timpa data ada, tidak pakai `mal_id` milik baris lain, fallback pencarian 8 kandidat, cache kegagalan `cari()`/`berjalan()` 60 detik |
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
# opsional (demo offline): impor 14.224 anime katalog dari dump
php artisan anime:import-katalog
php artisan anime:gabung-duplikat           # opsional: gabung baris kembar judul/alt; --dry-run untuk lihat rencana
php artisan anime:perkaya --limit=1000      # opsional: isi metadata kosong lewat AniList (butuh internet)
php artisan storage:link
php artisan serve
```
Laragon: `http://anime-vibe.test` — **catatan mesin ini**: Apache Laragon memakai PHP 8.1.10 sedangkan dependency butuh PHP >= 8.2, jadi `anime-vibe.test` menghasilkan 500 `platform_check`. Gunakan `php artisan serve` (PHP CLI 8.x) atau ubah versi PHP Laragon ke 8.2+.
Catatan Windows: `cURL error 60` -> set `curl.cainfo` & `openssl.cafile` di `php.ini`.
Jaringan lokal saat verifikasi: Jikan timeout (5 detik) dari mesin ini, fallback AniList yang berhasil; karena itu `JIKAN_TIMEOUT=5` membuat permintaan pertama bisa ~5 detik, permintaan berikutnya dilayani cache (0,3 detik). Bila kedua API gagal, kegagalan di-cache 60 detik (`AnimeApiService::ingat`) sehingga request berikutnya langsung menjawab.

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
15. `welcome.blade.php` tidak dipakai. `docs/laporan.pdf`/`laporan.html`/`erd.*` adalah dokumen laporan lama, bisa tidak cocok dengan UI/struktur sekarang. `docs/screenshots/` sudah berisi 7 screenshot tampilan baru (6 desktop 1440x900 + 1 mobile 390x844); yang belum diambil (`04`, `07`–`10`, `12`) tercatat di `docs/screenshots/README.md`.
16. **Keamanan**: repo public, jangan commit `.env`/sandi/token. `trustProxies(at: '*')` penting di Railway. `ADMIN_PASSWORD` kosong = sandi admin acak; seeder `updateOrCreate` menimpa sandi saat `db:seed` dijalankan ulang.
17. **Filter konten dewasa** ada di `normalisasi()` Jikan & AniList (genre `Hentai`/`Ecchi` -> `null`) + `isAdult: false` di query AniList.
18. **Mesin ini**: Jikan sering timeout; fallback AniList yang menjawab. Jangan panik bila permintaan pencarian pertama ~11 detik (lihat 13).

---

## 15. Scope File Jika Perlu Mengubah Sesuatu

| Ingin mengubah | File yang perlu dibaca/diedit |
|---|---|
| Tampilan halaman | `resources/views/...` + `public/css/app.css` (+ token di `docs/DESIGN.md`) |
| Rencana kerja & pembagian tugas tim | `docs/RENCANA_KERJA_TIM.md` (audit sisa pekerjaan, backlog P0/P1/P2, 5 peran) |
| Catatan tim, kondisi lokal, deploy, troubleshooting | `docs/CATATAN_TIM.md` (dipindah dari README agar README sesuai format modul) |
| Data/relasi user-anime | `database/migrations/`, `app/Models/Anime.php`, `UserAnime.php`, `User.php`, `AnimeController` (`myList`, `tambahKeDaftar`, `hapusDariDaftar`, `toggleFavorit`, `updateProgres`) |
| Auto-sync & cache API | `app/Services/AnimeApiService.php`, `JikanService.php`, `AniListService.php`, `AnimeController` (`index`, `home`, `katalogMusimBerjalan`, `simpanKatalog`), config `services.auto_catalog` |
| Modal Add to List / JS | `resources/views/anime/_modal-tambah.blade.php`, `public/js/add-to-list.js`, `public/js/my-list.js` |
| Form master anime | `resources/views/anime/_form.blade.php`, `create/edit.blade.php`, `public/js/anime-form.js` |
| Aturan akses | `AppServiceProvider` (Gate `kelola-anime`, `kelola-ulasan`), `RoleMiddleware`, `routes/web.php` |
| API JSON | `routes/api.php`, `AnimeApiController`, `AnimeResource`, `UlasanResource` |
| Katalog offline | `database/data/anime_katalog.sql`, `app/Console/Commands/ImportAnimeKatalog.php`, `docker/entrypoint.sh` |
| Deploy / environment | `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `.env.example`, `DatabaseSeeder` |
| Test | `tests/Feature/*` |
