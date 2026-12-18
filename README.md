# Anime Vibe

Proyek akhir Pemrograman Web Lanjut (K43PWL) â€” TRPL Politani Samarinda.

Aplikasi web katalog anime ala MyAnimeList: database anime master diisi otomatis dari API publik
Jikan (MyAnimeList) dengan cadangan AniList + cache, setiap user punya daftar pribadi (status
tontonan, progres episode, skor, favorit, catatan), dilengkapi CRUD admin, ulasan, upload gambar,
login/role, dan REST API milik sendiri.

Aplikasi online: https://web-production-0fb21c05.up.railway.app

---

## 1. Anggota Kelompok dan Peran

| Nama | NIM | Peran (modul) |
|------|-----|---------------|
| Juli | *(isi NIM Juli)* | Ketua / Integrator + UI/UX Designer |
| Nisa | H253600465 | CRUD & Validasi |
| Muhamad Riski Wagiman | H253600459 | Database + Integrasi API |
| *Nabiel sahri* | *H253600451* | Keamanan |
| *(isi nama anggota 5)* | *(isi NIM)* | File & API Sendiri |

Pembagian tugas teknis di kode:

- **Juli â€” Ketua / Integrator + UI/UX Designer**: koordinasi tim, review & approve PR, menyiapkan laptop
  demo, desain tampilan (Figma AniVibe, token & komponen di `public/css/app.css`, `docs/DESIGN.md`), serta
  memastikan layout Blade (`resources/views/layouts/app.blade.php`, `_navbar.blade.php`) dan penggabungan
  kode semua anggota berjalan.
- **Anggota 2 â€” CRUD & Validasi**: form & interaksi CRUD â€” form master anime
  (`resources/views/anime/_form.blade.php`, `create.blade.php`, `edit.blade.php`), form/edit ulasan
  (`resources/views/ulasan/`), modal Add to List (`anime/_modal-tambah.blade.php`), tombol hapus +
  konfirmasi, `old()`, pesan validasi Bahasa Indonesia, flash/toast (`layouts/_toast.blade.php`,
  `public/js/toast.js`), halaman error (`resources/views/errors/`), layout/partial/JS/CSS (`public/js/`,
  `public/css/app.css`).
- **Anggota 3 â€” Muhamad Riski Wagiman (H253600459) â€” Database + Integrasi API** (dua peran karena kelompok 5 orang):
  - Database: migration (`database/migrations/`), model & relasi (`app/Models/User.php`, `Anime.php`,
    `UserAnime.php`, `Ulasan.php`), seeder data contoh & akun uji (`database/seeders/DatabaseSeeder.php`),
    ERD (`docs/erd.png`).
  - Integrasi API: service Guzzle `app/Services/JikanService.php` + cadangan `app/Services/AniListService.php`
    lewat `AnimeApiService` (cache musim berjalan 6 jam, pencarian 10 menit, detail 6 jam), auto-sync hasil
    API ke tabel `anime` (`AnimeController::index`, `home`, `simpanKatalog`), switch `ANILIST_FALLBACK`.
- **Anggota 4 â€” Keamanan**: login/register/logout (`app/Http/Controllers/Auth/AuthController.php`),
  `RoleMiddleware`, role admin/user, Gate `kelola-anime` & `kelola-ulasan` di
  `app/Providers/AppServiceProvider.php`, halaman 403 (`resources/views/errors/403.blade.php`), halaman admin
  pengguna (`AdminController`, `resources/views/admin/pengguna.blade.php`), aturan validasi backend CRUD.
- **Anggota 5 â€” File & API Sendiri**: upload poster anime dan foto ulasan ke disk `public`
  (`storage:link`, validasi tipe & ukuran, hapus file lama), endpoint `routes/api.php`, API Resource
  (`app/Http/Resources/`), `README.md`, dokumen `docs/`, feature test, deploy online.

---

## 2. API Publik yang Dipakai

- **API utama**: [Jikan v4](https://docs.api.jikan.moe/) â€” Anime & Manga (sumber data MyAnimeList), gratis,
  tanpa API key.
- **API cadangan**: [AniList GraphQL](https://docs.anilist.co/) â€” dipanggil otomatis saat Jikan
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

Prasyarat: PHP 8.2 atau lebih baru (ekstensi `curl`, `intl`, `pdo_mysql`, `mbstring`, `openssl`),
Composer, MySQL/MariaDB.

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

- [x] **Struktur MVC, routing, named route** â€” semua halaman lewat controller, memakai `route()`.
- [x] **Blade layout & partial** â€” satu layout utama dengan `@yield`, navbar partial
  `layouts/_navbar.blade.php`, footer, toast, form dipakai ulang lewat `_form.blade.php` (anime & ulasan),
  kartu `anime/_card.blade.php`, modal Add to List `_modal-tambah.blade.php`.
- [x] **Migration & seeder** â€” tabel `users`, `anime`, `user_anime`, `ulasan` (4 tabel, 4 foreign key:
  `user_anime.user_id`, `user_anime.anime_id`, `ulasan.user_id`, `ulasan.anime_id`); seeder mengisi 4 anime
  master contoh, entri My List untuk akun admin & user demo.
- [x] **Model & relasi Eloquent** â€” `User hasMany UserAnime/Ulasan`, `Anime hasMany UserAnime/Ulasan`,
  `UserAnime belongsTo User/Anime`, `Ulasan belongsTo Anime/User`; daftar relasi memakai `with()`/`load()`
  (bebas N+1).
- [x] **CRUD + validasi + flash** â€” CRUD lengkap untuk 3 entitas: **Anime master** (admin: create/edit/delete
  + upload poster), **My List** (`user_anime`: tambah/edit lewat modal Add to List, hapus dengan konfirmasi,
  validasi status/progres/skor), dan **Ulasan** (tulis/edit/hapus + foto); validasi pesan Bahasa Indonesia,
  `old()`, flash sukses/gagal.
- [x] **Autentikasi** â€” register, login, logout; semua halaman olah data (My List, form, modal, ulasan)
  terlindungi middleware `auth`.
- [x] **Otorisasi** â€” 2 role (`admin`, `user`), middleware `role`, Gate `kelola-anime` (khusus admin) dan
  `kelola-ulasan` (pemilik/admin), halaman 403 khusus.
- [x] **File & storage** â€” upload poster anime dan foto ulasan (validasi tipe `jpg,jpeg,png,webp` dan ukuran
  maks 2 MB), disimpan di disk `public`; file lama dihapus saat diganti.
- [x] **RESTful API milik sendiri** â€” endpoint GET daftar + detail di `routes/api.php` dengan API Resource
  dan status 200/404 yang benar.
- [x] **Konsumsi API publik** â€” Guzzle di `JikanService` (utama) dan `AniListService` (cadangan) via
  `AnimeApiService`, URL dari `.env` + `config/services.php`, opsi timeout, `try/catch GuzzleException`,
  pesan ramah saat API gagal; item bergenre `Hentai`/`Ecchi` disaring.
- [x] **Alur "API ke database"** â€” saat Home/Catalog dibuka atau dicari, data diambil dari Jikan/AniList lalu
  otomatis di-upsert ke tabel `anime` master (berdasarkan `mal_id`) dan di-cache; user menekan + pada kartu
  untuk menyimpannya ke `user_anime` dan mengolahnya (status, progres, skor, favorit, catatan, ulasan).
- [x] **Bonus â€” Cache** â€” `Cache::remember`: musim berjalan 6 jam, pencarian 10 menit, detail tambahan
  (karakter + episode) 6 jam, genre 10 menit.
- [x] **Bonus â€” Feature test** â€” 72 test, 360 assertion, lulus semua (`php artisan test`).
- [x] **Bonus â€” Deploy online** â€” Railway: https://web-production-0fb21c05.up.railway.app (langkah deploy di
  `docs/CATATAN_TIM.md`).

---

## 6. Alamat Endpoint API Milik Sendiri

Semua endpoint mengembalikan JSON dengan API Resource; buka di browser setelah `php artisan serve`.

| Method | Alamat | Keterangan |
|--------|--------|------------|
| GET | `/api/anime` | Daftar anime master (paginasi). Filter opsional: `?q=`, `?genre=`, `?tipe=` (TV/Movie/OVA/ONA/Special/Music), `?tahun=` (mis. 2023), `?status_tayang=` (Airing/Finished/Upcoming), `?per_page=` (default 20, maks 100). |
| GET | `/api/anime/{id}` | Detail satu anime beserta ulasan. Mengembalikan JSON 404 jika tidak ada. |

Contoh uji: `/api/anime` (200), `/api/anime?q=naruto` (200), `/api/anime?tipe=TV&tahun=2023` (200), `/api/anime/999999` (404 JSON).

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
      "ulasan": [],
      "created_at": "2026-12-15T00:00:00.000000Z"
    }
  ],
  "links": { "...": "..." },
  "meta": { "...": "..." }
}
```

---

## 7. Dokumentasi Lain

- ERD: `docs/erd.png` (sumber SVG `docs/erd.svg`)
- Screenshot halaman: `docs/screenshots/` (screenshot lama sudah dihapus; daftar yang perlu diisi ulang ada di `docs/screenshots/README.md`)
- Laporan: `docs/laporan.pdf` (sumber `docs/laporan.html`)
- Arsitektur & peta kode: `docs/ARSITEKTUR.md`
- Desain & token: `docs/DESIGN.md`, `docs/design-tokens.json`
- Rencana kerja & pembagian tugas tim: `docs/RENCANA_KERJA_TIM.md`
- Penjelasan peran C (Database + Integrasi API) + tanya jawab presentasi: `docs/PENJELASAN_PERAN_C.md` (versi PDF: `docs/PENJELASAN_PERAN_C.pdf`)
- Penjelasan kode peran C baris per baris: `docs/PENJELASAN_KODE_PERAN_C.md` (versi PDF: `docs/PENJELASAN_KODE_PERAN_C.pdf`)
- Catatan tim, operasional, deploy, dan troubleshooting: `docs/CATATAN_TIM.md`
