# Penjelasan Peran C — AniVibe (Database + Integrasi API)

Disusun untuk: **Muhamad Riski Wagiman** — NIM **H253600459**
Lingkup: task `C-1` s/d `C-7` (17–18 Des 2026). Versi PDF ada di folder Downloads mesin lokal.

---

## 1. Gambaran Umum & Posisi Peran C

AniVibe adalah aplikasi web katalog anime ala MyAnimeList. Katalog diambil dari API publik
**Jikan v4** dengan cadangan **AniList GraphQL**, disimpan ke tabel `anime`, dan di-cache.
Setiap user punya daftar pribadi (`user_anime`) dan ulasan (`ulasan`).

Peran C memegang dua modul sekaligus (diperbolehkan untuk kelompok 5 orang):

- **C1 — Database**: migration, model & relasi, seeder, ERD, index, dump katalog.
- **C2 — Integrasi API**: service Guzzle (`JikanService`, `AniListService`), orkestrator + cache
  (`AnimeApiService`), `config/services.php`, alur auto-sync API ke DB, command perkaya, filter API.

### Struktur database (4 tabel aplikasi)

| Tabel | Isi | Relasi |
|---|---|---|
| `users` | akun (nama, email, password, role `admin`/`user`) | hasMany `user_anime`, hasMany `ulasan` |
| `anime` | master publik: `mal_id` (unik), judul, tahun, `tipe`, `status_tayang`, `musim`, `studio`, `genre` (string koma), `skor` publik, `episode`, sinopsis, poster, trailer | hasMany `user_anime`, hasMany `ulasan` |
| `user_anime` | daftar pribadi: status, episode_ditonton, skor pribadi, favorit, catatan — unik per `(user_id, anime_id)` | belongsTo `user`, belongsTo `anime` |
| `ulasan` | rating 1–10, komentar, tanggal tonton, foto | belongsTo `user`, belongsTo `anime` |

> Kolom personal **tidak ada** di tabel `anime`; semuanya di `user_anime` (struktur ala MyAnimeList).

---

## 2. Alur Data API → Database

```
Browser → AnimeController (home/index/show) → AnimeApiService
   ↓ cache meleset?
JikanService (utama) → gagal/timeout? → AniListService (cadangan)
   ↓ dinormalisasi → simpanKatalog() upsert ke tabel anime (kunci mal_id)
Cache (Cache::remember / ingat) · Model Anime · Blade / API Resource
```

Cache: `api.berjalan.<limit>` 6 jam · `api.cari.<md5>` 10 menit ·
`api.detail.v2.<malId>.<total>` 6 jam (10 menit bila gagal) · `jikan.cari.*`/`anilist.cari.*` 600 dtk ·
`anime.genres` 600 dtk · (baru C-5) kegagalan `null` di-cache **60 detik**.

---

## 3. Ringkasan Task C

| ID | Judul | Status | Inti hasil |
|---|---|---|---|
| C-1 | Gabung judul kembar & cegah duplikat baru | Selesai (17 Des) | `anime:gabung-duplikat`, 13 grup/14 baris digabung; `simpanKatalog()` cocokkan judul juga |
| C-2 | Command `anime:perkaya` | Selesai (18 Des) | Crawl AniList + `cariBanyak`; 1.056 `mal_id`, 1.107 metadata terisi |
| C-3 | Verifikasi detail Characters + episode | Selesai (18 Des) | 6 karakter berfoto + 28 episode berjudul, cache 6 ms |
| C-4 | Index database | Selesai (18 Des) | migration `2026_12_17_000022_add_indexes_for_catalog.php`; EXPLAIN memakai index |
| C-5 | Tangani Jikan lambat/mati | Selesai (18 Des) | `JIKAN_TIMEOUT` default 5 dtk + cache kegagalan 60 dtk |
| C-6 | Filter API `tipe`/`tahun` + dokumentasi | Selesai (18 Des) | `?tipe=`, `?tahun=`, `?status_tayang=`; contoh response di README |
| C-7 | Regenerasi dump katalog | Selesai (18 Des) | 14.224 baris, 14 kolom, diuji fresh install |

---

## 4. C-1 — Gabung Judul Kembar

**Masalah:** auto-sync bisa membuat dua baris untuk anime yang sama (satu tanpa `mal_id`, satu dari API).

**Solusi:** `php artisan anime:gabung-duplikat {--dry-run}` mencari grup judul/alternatif sama
(case-insensitive, tahun & episode sama, tepat 1 baris punya `mal_id` = keeper), isi field kosong
keeper dari duplikat, pindahkan `user_anime`/`ulasan` (bentrok user: ambil `updated_at` terbaru),
hapus duplikat. `simpanKatalog()` sekarang mencocokkan `mal_id` dulu, lalu judul/alternatif
(case-insensitive, tahun sama, `mal_id` NULL) sebelum membuat baris baru.

**Hasil:** 13 grup digabung (14 baris dihapus), 0 judul kembar. Test `GabungDuplikatTest` (4).

---

## 5. C-2 — Command `anime:perkaya`

**Masalah:** dari 14.228 anime hanya 76 punya `mal_id` dan 49 punya `tipe`/`status_tayang`/`musim`/`studio`
→ badge kartu, filter Catalog, dan detail Characters/Episodes kosong.

**Solusi:** `php artisan anime:perkaya {--limit=50} {--sleep=1}` di
`app/Console/Commands/PerkayaAnimeKatalog.php`:

1. Ambil baris yang masih ada kolom kosong (`mal_id` NULL/0, `tipe`, `status_tayang`, `musim`,
   `studio`, `trailer_youtube_id`), urut `skor` tertinggi.
2. **Pass 1 — crawl halaman AniList**: `halamanPopuler($page, 50, 'SCORE_DESC')`, 1 request = 50 anime =
   1 poin kuota; cocokkan lewat `mal_id` atau judul/alternatif (+ tahun sebagai penentu). Berhenti bila
   halaman < 40 item atau 3 halaman berturut tanpa cocok.
3. **Pass 2 — search sisa**: `cariBanyak($judul)` kirim maks 10 judul dalam satu query GraphQL
   (alias `a0: Media(search: $t0, ...)`); masih tidak cocok → `cari()` 8 kandidat.
4. **Aturan aman**: hanya isi kolom kosong (`mal_id = 0` dianggap kosong), data ada tidak ditimpa,
   `mal_id` milik baris lain tidak dipakai ulang.

**Rate limit:** AniList 30 poin/menit; kalau HTTP 429 `AniListService::post()` membaca `Retry-After`
(maks 60 dtk) lalu coba sekali lagi.

**Hasil:** `mal_id` 76 → **1.056**; metadata 49 → **1.107**. Bucket skor ≥ 8,5 (137 baris) terisi semua.
Test `PerkayaKatalogTest` (6, mock `AniListService`).

---

## 6. C-3 — Verifikasi Detail Characters & Episode

Task verifikasi. `AnimeApiService::detailTambahan($malId, $totalEpisode)`:
cache `api.detail.v2.{malId}.{totalEpisode}` → Jikan `characters` + `episodes` (timeout 4 dtk via
`halamanCepat`) → fallback `AniListService::detail()` → kalau kosong bangkitkan `Episode N` (maks 60).

Uji live `detailTambahan(52991, 28)`: ±4,6 dtk (Jikan timeout → AniList) → 6 karakter berfoto
+ 28 episode berjudul; panggilan kedua **6 ms** (cache). Test `FigmaDesainTest` lulus.

---

## 7. C-4 — Index Database

Migration `database/migrations/2026_12_17_000022_add_indexes_for_catalog.php`:

- `anime`: `skor`, `tahun`, `tipe`, `status_tayang`, `musim`
- `user_anime`: `(user_id, status)` komposit
- `ulasan`: `anime_id` (di MySQL sudah otomatis dari FK → dicek `Schema::hasIndex` agar aman di SQLite)

Bukti: `migrate --force` sukses (347 ms); `EXPLAIN SELECT * FROM anime WHERE tipe='TV' ORDER BY skor DESC`
→ `key: anime_tipe_index`; `WHERE tipe='TV' AND tahun=2023` → `index_merge` (`anime_tipe_index` +
`anime_tahun_index`). Search judul tetap `LIKE %q%` (belum FULLTEXT). `down()` menghapus index.

---

## 8. C-5 — Jikan Lambat/Mati

- `JIKAN_TIMEOUT` default 10 → **5 detik** (`config/services.php`, `.env.example`); `halamanCepat` tetap 4 dtk.
- `AnimeApiService::ingat($key, $ttl, $ambil)`: sukses → cache sesuai TTL (6 jam / 10 menit);
  `null` → disimpan sebagai `false` selama **60 detik** (pembeda "tidak ada key" = `null` vs "baru gagal" = `false`).
  Dipakai `berjalan()` dan `cari()`.
- `ANILIST_FALLBACK=true` (default) tetap fallback ke AniList; `false` = Jikan saja.
- Test: mock Jikan `null`, dipanggil 2× → service Jikan hanya dipanggil **sekali**.

---

## 9. C-6 — Filter API `tipe`/`tahun` + Dokumentasi

`AnimeApiController::index()` menerima `?tipe=`, `?tahun=`, `?status_tayang=` (selain `q`, `genre`,
`per_page`). Test baru di `ApiTest`: `test_api_anime_filter_tipe_dan_tahun`,
`test_api_anime_filter_status_tayang`. README: tabel endpoint + contoh response nyata
`GET /api/anime?tipe=TV&tahun=2023&per_page=1`.

---

## 10. C-7 — Regenerasi Dump Katalog

`database/data/anime_katalog.sql` ditulis ulang dari DB lokal: **14.224 baris**, 14 kolom
(termasuk `tipe,status_tayang,musim,studio`), ~10,9 MB, tanpa 4 judul seeder. Format tetap
`INSERT IGNORE INTO anime (...) VALUES (...);`.

Uji di DB terpisah `anime_vibe_cleancheck` (lalu dihapus): `migrate --seed` + `anime:import-katalog`
→ 14.228 anime, 0 judul kembar, 0 `mal_id` ganda, 1.107 ber-`tipe`. Angka dokumentasi diperbarui.

---

## 11. File yang Diubah/Dibuat

| File | Jenis | Task |
|---|---|---|
| `app/Console/Commands/PerkayaAnimeKatalog.php` | baru | C-2 |
| `app/Services/AniListService.php` | ubah | C-2 (`cariBanyak`, `halamanPopuler`, `post` retry 429) |
| `app/Services/AnimeApiService.php` | ubah | C-5 (`ingat` cache kegagalan) |
| `config/services.php`, `.env.example` | ubah | C-5 (`JIKAN_TIMEOUT=5`) |
| `database/migrations/2026_12_17_000022_add_indexes_for_catalog.php` | baru | C-4 |
| `app/Http/Controllers/Api/AnimeApiController.php` | ubah | C-6 |
| `tests/Feature/PerkayaKatalogTest.php` | baru | C-2, C-5 |
| `tests/Feature/ApiTest.php` | ubah | C-6 |
| `database/data/anime_katalog.sql` | regenerasi | C-7 |
| `README.md`, `docs/RENCANA_KERJA_TIM.md`, `docs/RINGKASAN_PERAN_TIM.md`, `docs/ARSITEKTUR.md`, `docs/CATATAN_TIM.md` | ubah | nama/NIM, status, angka, dokumentasi |

---

## 12. Angka Sebelum vs Sesudah

| Pengecekan | Sebelum | Sesudah |
|---|---|---|
| Total anime | 14.227 | 14.228 |
| Punya `mal_id` (> 0) | 76 | **1.056** |
| Punya metadata (`tipe`/`status_tayang`/`musim`/`studio`) | 49 | **1.107** |
| Index `anime` | `id`, `mal_id` | + `skor`, `tahun`, `tipe`, `status_tayang`, `musim` |
| `JIKAN_TIMEOUT` default | 10 dtk | 5 dtk + cache gagal 60 dtk |
| Dump katalog | 14.235 baris, 10 kolom | 14.224 baris, 14 kolom |
| Test | 64 (320 assertion) | **72 (360 assertion)** → per 18 Des 2026: **113 (696 assertion)** setelah bagian D/E + E2E alur kritis masuk |

---

## 13. Persiapan Presentasi — Tanya Jawab

**Pembuka:** "Saya memegang dua peran: Database dan Integrasi API. Di database saya urus migration,
model, relasi, seeder, ERD, index, dan dump katalog. Di integrasi API saya urus service Jikan/AniList,
normalisasi, cache, fallback, dan simpan data API ke tabel anime."

1. **Kenapa status tontonan tidak di tabel `anime`?** `anime` master publik untuk semua user;
   status/progres/skor pribadi/favorit/catatan milik user → `user_anime`, unik `(user_id, anime_id)`.
2. **Relasi tabel?** `users` 1–n `user_anime` n–1 `anime`; `users` 1–n `ulasan` n–1 `anime`.
3. **Kenapa dua API?** Jikan utama (MyAnimeList); dari jaringan lokal Jikan sering timeout dan
   rate limit ketat → AniList cadangan otomatis (`ANILIST_FALLBACK`).
4. **Bagaimana data API masuk DB?** Semua hasil dinormalisasi ke bentuk array sama → `simpanKatalog()`
   upsert berdasarkan `mal_id`; kalau tidak ada dicocokkan judul/alternatif agar tidak dobel.
5. **Apa itu `anime:perkaya`?** Perintah artisan untuk mengisi kolom kosong (mal_id, tipe,
   status_tayang, musim, studio, trailer) dari AniList — 1.056 mal_id & 1.107 metadata.
6. **Kenapa crawl halaman, bukan search per judul?** Kuota AniList 30 poin/menit; search = 1 poin
   per judul, crawl `Page(perPage:50)` = 1 poin untuk 50 anime. `cariBanyak` (10 judul/query) cadangan.
7. **Kalau 429?** `post()` baca `Retry-After`, tunggu (maks 60 dtk), coba sekali lagi; `--sleep` jeda antar request.
8. **Apakah command menimpa data?** Tidak — hanya isi kolom kosong, `mal_id=0` dianggap kosong,
   `mal_id` milik baris lain tidak dipakai; aman dijalankan berulang.
9. **Apa itu index & buktinya?** Struktur B-tree seperti daftar isi; `EXPLAIN` menunjukkan query
   filter memakai `anime_tipe_index` / `index_merge`.
10. **Kenapa judul tidak di-index?** Pencarian `LIKE '%kata%'` tidak bisa memakai index B-tree;
    FULLTEXT mengubah query dan belum perlu.
11. **Kalau Jikan mati saat buka beranda?** Timeout 5 dtk → fallback AniList; kalau keduanya gagal,
    `null` di-cache 60 dtk → request berikutnya tidak menunggu.
12. **Kenapa kegagalan disimpan sebagai `false`?** Agar beda dengan "key tidak ada" (`null`).
13. **Detail karakter & episode?** `detailTambahan()`: Jikan (timeout 4 dtk) → AniList → generate
    `Episode N`; cache `api.detail.v2.<malId>.<total>` 6 jam.
14. **Apa itu dump katalog?** File SQL `INSERT IGNORE INTO anime ...` untuk demo offline; regenerate
    setelah dedupe + perkaya, tanpa 4 judul seeder agar fresh install tidak dobel.
15. **Bukti tidak merusak fitur lain?** `php artisan test`: 113 lulus (696 assertion) per 18 Des 2026
    (saat bagian C selesai: 72 lulus / 360 assertion, termasuk 8 test baru `C-2`/`C-6`).
16. **Kenapa test tidak panggil internet?** `phpunit.xml`: `AUTO_CATALOG=false`, `CACHE_STORE=array`,
    SQLite in-memory; service di-mock.
17. **Migration bisa rollback?** Ya, `down()` hapus index (dengan cek `Schema::hasIndex`).
18. **Kenapa `ulasan(anime_id)` dicek dulu?** MySQL otomatis buat index dari FK (bisa bentrok nama),
    SQLite belum tentu; `Schema::hasIndex` mengamankan keduanya.

**Penutup:** "Skema & index sudah siap; data Jikan/AniList otomatis masuk dan di-cache dengan
fallback tahan API lambat/mati. Semua diuji 113 test lulus."

---

## 14. Glosarium

| Istilah | Arti singkat |
|---|---|
| Migration | File PHP definisi perubahan skema DB (tabel, kolom, index) agar bisa dijalankan di mesin tim lain |
| Seeder | Pengisi data awal (akun admin/user, 4 anime contoh) |
| Model Eloquent | Kelas representasi tabel + relasi `hasMany`/`belongsTo` |
| Upsert | Update jika ada, insert jika belum (di sini berdasarkan `mal_id`) |
| Normalisasi data | Menyamakan bentuk data Jikan & AniList ke satu format array internal |
| Cache / TTL | Penyimpanan sementara hasil agar tidak memanggil API lagi; TTL = lama data disimpan |
| Fallback | Rencana cadangan saat sumber utama gagal (Jikan → AniList) |
| Rate limit / 429 | Batas jumlah request; server balas HTTP 429 + `Retry-After` |
| Index | Struktur pencarian (B-tree) mempercepat `WHERE`/`ORDER BY` |
| EXPLAIN | Perintah SQL melihat rencana eksekusi query untuk bukti index terpakai |
| Artisan | CLI Laravel; command kustom di `app/Console/Commands` |
| Guzzle | Library HTTP client PHP untuk memanggil Jikan/AniList |
| GraphQL | Satu endpoint dengan query terstruktur (dipakai AniList) |
| Feature test | Test otomatis perilaku aplikasi (route, command, service) |
| Dump SQL | File berisi perintah SQL mengisi database dari nol |

---

## 15. Cara Menjalankan Ulang

```bash
php artisan test
php artisan migrate --force
php artisan anime:perkaya --limit=1000 --sleep=1
curl "http://127.0.0.1:8002/api/anime?tipe=TV&tahun=2023&per_page=1"
php artisan anime:import-katalog
```

Branch: `feat/C-2-C-7-backend-data-api` (commit `3a54a7b`).
