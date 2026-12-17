# Ringkasan Peran Tim — AniVibe

Dokumen ringkas untuk dibaca anggota tim (dan agent mereka) sebelum masuk ke tugas detail.
Isinya: 5 posisi di tim ini, peran modul masing-masing, bagian web yang jadi tanggung jawabnya,
dan daftar tugas yang bisa langsung dikerjakan kalau memilih peran itu.

- Rincian per task (file, langkah, verifikasi, estimasi): `docs/RENCANA_KERJA_TIM.md` bagian 3
- Peta kode & arsitektur: `docs/ARSITEKTUR.md`
- Catatan teknis & troubleshooting: `docs/CATATAN_TIM.md`
- Format README sesuai modul: `README.md`

Kondisi terakhir: 17 Desember 2026, commit `e360204` — 60 test lulus (302 assertion).
Data lokal: 14.240 anime (0 tanpa poster), 76 ber-`mal_id`, 49 ber-metadata `tipe`/`status_tayang`/`musim`/`studio`,
11 judul kembar, 7 entri `user_anime`, 2 user, 0 ulasan. `.env` lokal `ANILIST_FALLBACK=false` (mode Jikan saja).

---

## Ringkasan Cepat (5 Posisi)

| Kode | Nama | Peran modul | Bagian web yang dipegang | Backlog utama |
|---|---|---|---|---|
| A | Juli | Ketua / Integrator + UI/UX Designer | Koordinasi tim, review PR, laptop demo, desain Figma & `public/css/app.css` | `A-1` s/d `A-8` |
| B | (isi nama) | CRUD & Validasi | Form CRUD anime/ulasan, modal Add to List, `old()`, flash/toast, konfirmasi hapus, halaman error, layout Blade/partial/JS/CSS | `B-1` s/d `B-11` |
| C | (isi nama) | Database + Integrasi API | Migration/model/relasi/seeder/ERD + service Guzzle Jikan/AniList, cache, auto-sync API ke tabel `anime` | `C-1` s/d `C-7` |
| D | (isi nama) | Keamanan | Auth login/register/logout, role admin/user, `RoleMiddleware`, Gate `kelola-anime`/`kelola-ulasan`, 403, throttle Terms, aturan validasi backend CRUD | `D-1` s/d `D-8` |
| E | (isi nama) | File & API Sendiri | Upload poster & foto ulasan, `routes/api.php` + API Resource, README/docs, feature test, CI, deploy (bonus) | `E-1` s/d `E-7` |

Catatan pembagian: Juli memegang Ketua/Integrator sekaligus UI/UX (UI/UX tidak ada di tabel peran modul).
Sesuai aturan modul ("satu orang boleh memegang dua peran jika kelompok berisi 5 orang"), C merangkap
Database + Integrasi API. Total 6 peran modul terbagi habis ke 5 orang.

---

## A — Juli · Ketua / Integrator + UI/UX Designer

Yang jadi tanggung jawabnya:
- Sebagai ketua: bagi tugas mingguan, pantau status backlog, review & approve semua PR (perubahan tampilan
  wajib approve Juli), pimpin latihan demo 15 menit, siapkan laptop demo (DB terisi + akun admin/user).
- Sebagai UI/UX: desain Figma AniVibe, token & komponen di `public/css/app.css` & `docs/DESIGN.md`,
  review visual, dokumentasi screenshot.
- Teknis layout Blade & merge dibantu B.

Bisa dikerjakan (ringkas):
- `A-1` Desain halaman Profil / Pengaturan akun (3 jam)
- `A-2` Desain field Notes di modal Add to List (1 jam)
- `A-3` Review desain toast & mini-interaction My List (1 jam)
- `A-4` Tetapkan daftar label bahasa UI final — Inggris atau Indonesia (2 jam)
- `A-5` Audit aksesibilitas tampilan (kontras, heading, alt, target sentuh) (3 jam)
- `A-6` Desain skeleton/loading state beranda (2 jam)
- `A-7` Review PR tampilan (rutin)
- `A-8` Koordinasi ketua: pantau backlog & latihan demo (rutin)

File yang perlu dikuasai untuk presentasi: `public/css/app.css`, `docs/DESIGN.md`, `docs/ARSITEKTUR.md`,
Figma AniVibe, `docs/screenshots/`.

---

## B — (nama) · CRUD & Validasi

Yang jadi tanggung jawabnya:
- Form & interaksi CRUD: form master anime (`resources/views/anime/_form.blade.php`, `create`, `edit`),
  form/edit ulasan (`resources/views/ulasan/`), modal Add to List (`anime/_modal-tambah.blade.php`),
  tombol hapus + konfirmasi, `old()`, pesan validasi Bahasa Indonesia, flash/toast.
- Layout Blade/partial (`layouts/app`, `_navbar`, `_toast`, `anime/_card`), halaman error, seluruh
  `public/js/*` dan `public/css/app.css`; bantu ketua di sisi teknis merge.
- Modal Add to List butuh atribut `data-*` lengkap di tombol `[data-add-anime]`; halaman admin/ulasan
  masih perlu disamakan dengan desain baru.

Bisa dikerjakan (ringkas):
- `B-1` Restyle form admin, tabel pengguna, form/edit ulasan (5 jam)
- `B-2` Halaman error 404 / 419 / 500 berdesain AniVibe (2 jam)
- `B-3` Focus trap modal Add to List + kembalikan fokus ke tombol pemicu (3 jam)
- `B-4` Hero slider: pause saat hover & tab tidak aktif, skip autoplay saat reduced-motion (2 jam)
- `B-5` Cache busting aset CSS/JS `?v=<filemtime>` (2 jam)
- `B-6` Toast untuk aksi AJAX My List (stepper progres & favorit) (2 jam)
- `B-7` Terapkan label bahasa UI final dari `A-4` (2 jam)
- `B-8` Bersihkan CSS mati (2 jam)
- `B-9` QA responsive 360-1440px semua halaman (3 jam)
- `B-10` Meta SEO & OpenGraph (3 jam)
- `B-11` Skeleton/loading state beranda (4 jam)

File yang perlu dikuasai untuk presentasi: `resources/views/anime/*.blade.php`,
`resources/views/ulasan/`, `resources/views/errors/`, `resources/views/layouts/*`, `public/js/*`,
`public/css/app.css`.

---

## C — (nama) · Database + Integrasi API

Yang jadi tanggung jawabnya:
- Database: migration (`database/migrations/`), model & relasi (`app/Models/`), seeder data contoh &
  akun uji (`database/seeders/DatabaseSeeder.php`), ERD (`docs/erd.png`).
- Integrasi API: `app/Services/JikanService.php` (utama), `AniListService.php` (cadangan),
  `AnimeApiService.php` (cache musim 6 jam, pencarian 10 menit, detail 6 jam), auto-sync hasil API ke
  tabel `anime` (`AnimeController::index`, `home`, `simpanKatalog`), switch `ANILIST_FALLBACK`.
- Kondisi data sekarang: 11 judul kembar (22 baris), 14.164 anime belum punya `mal_id`, hanya 49 baris
  punya `tipe`/`status_tayang`/`musim`/`studio`, index tabel minim. Jikan timeout dari jaringan lokal;
  jangan menambah panggilan Jikan tanpa timeout pendek (`halamanCepat()` 4 dtk).

Bisa dikerjakan (ringkas):
- `C-1` Command `anime:gabung-duplikat` + cegah duplikat baru di `simpanKatalog()` (4 jam)
- `C-2` Command `anime:perkaya` isi `mal_id`/`tipe`/`status_tayang`/`musim`/`studio` via AniList (6 jam)
- `C-3` Verifikasi detail Characters + judul episode setelah `mal_id` terisi (2 jam)
- `C-4` Index database: `skor`, `tahun`, `tipe`, `status_tayang`, `musim`, `user_anime(user_id,status)`,
  `ulasan(anime_id)` (3 jam)
- `C-5` Tangani Jikan lambat/mati: turunkan timeout + cache kegagalan 60 dtk (3 jam)
- `C-6` Filter API `tipe` & `tahun` + dokumentasi contoh response nyata (2 jam)
- `C-7` Regenerasi dump katalog setelah dedupe & perkaya data (3 jam)

File yang perlu dikuasai untuk presentasi: `database/migrations/*`,
`database/seeders/DatabaseSeeder.php`, `app/Models/*`, `app/Services/*`, `config/services.php`,
`app/Http/Controllers/AnimeController.php` bagian `home`/`index`/`katalogMusimBerjalan`/`simpanKatalog`.

---

## D — (nama) · Keamanan

Yang jadi tanggung jawabnya:
- Auth: register, login, logout (`app/Http/Controllers/Auth/AuthController.php`), throttle login,
  proteksi halaman olah data dengan middleware `auth`.
- Otorisasi: 2 role (`admin`, `user`), `RoleMiddleware`, Gate `kelola-anime` (khusus admin) dan
  `kelola-ulasan` (pemilik/admin) di `app/Providers/AppServiceProvider.php`, `@can` + halaman 403
  (`resources/views/errors/403.blade.php`), halaman admin pengguna (`/admin/pengguna`).
- Validasi backend CRUD: aturan validasi, pesan Bahasa Indonesia, aturan upload foto/rating; bantu B di
  sisi backend. Yang sudah ada: login/register/logout, role, middleware, Gate, 403, hapus pengguna.

Bisa dikerjakan (ringkas):
- `D-1` Tautkan tombol Edit ulasan di halaman detail + test update ulasan (2 jam)
- `D-2` Test CRUD admin untuk kolom baru `tipe`/`status_tayang`/`musim`/`studio` (2 jam)
- `D-3` Reset password fungsional (password broker Laravel, mail log/Mailtrap) (6 jam)
- `D-4` Register: throttle + validasi checkbox Terms di server (2 jam)
- `D-5` Aturan ulasan (1 ulasan per user per anime, sanitasi, paginasi, empty state) (3 jam)
- `D-6` Implementasi halaman Profil / Pengaturan akun (setelah desain `A-1`) (4 jam)
- `D-7` Implementasi catatan pribadi di modal/detail (setelah keputusan `A-2`) (3 jam)
- `D-8` Terapkan label bahasa di controller/flash (setelah `A-4`) (1 jam)

File yang perlu dikuasai untuk presentasi: `app/Http/Controllers/Auth/AuthController.php`,
`app/Http/Middleware/RoleMiddleware.php`, `app/Providers/AppServiceProvider.php`,
`app/Http/Controllers/UlasanController.php`, `app/Http/Controllers/AdminController.php`,
`resources/views/errors/403.blade.php`.

---

## E — (nama) · File & API Sendiri

Yang jadi tanggung jawabnya:
- File & storage: upload poster anime di form master dan foto ulasan (validasi tipe `jpg,jpeg,png,webp`
  maks 2 MB), disk `public` + `storage:link`, hapus file lama saat diganti/dihapus.
- REST API milik sendiri: `routes/api.php` (`GET /api/anime`, `GET /api/anime/{id}`),
  `app/Http/Controllers/Api/AnimeApiController.php`, `AnimeResource`/`UlasanResource`, status 200/404 JSON.
- Dokumentasi & QA: `README.md` (format modul), `docs/CATATAN_TIM.md`, feature test, CI,
  deploy Railway (bonus), Pint.

Bisa dikerjakan (ringkas):
- `E-1` CI GitHub Actions: `composer install`, `php artisan test`, `pint --test`, badge (3 jam)
- `E-2` Rapikan format kode dengan Pint (1 jam)
- `E-3` E2E test alur kritis: register -> login -> Catalog -> Add to List -> My List -> stepper -> favorit ->
  hapus -> search/filter -> Detail (6 jam)
- `E-4` Verifikasi ulang deploy Docker/Railway dari nol + smoke test URL utama (3 jam)
- `E-5` Sinkronisasi dokumentasi & README (fitur terbaru, anggota + peran, screenshot) (3 jam)
- `E-6` Verifikasi ulang temuan responsive & aksesibilitas setelah `B-9`/`A-5` (2 jam)
- `E-7` Review kontrak JSON API & contoh response di README (setelah `C-6`) (2 jam)

File yang perlu dikuasai untuk presentasi: `app/Http/Controllers/AnimeController.php` bagian upload
(`store`/`update`/`destroy`), `app/Http/Controllers/UlasanController.php` bagian upload foto,
`app/Http/Controllers/Api/AnimeApiController.php`, `app/Http/Resources/AnimeResource.php`,
`routes/api.php`, `README.md`, `tests/Feature/`, `.github/workflows/`.

---

## Alur Kerja Singkat untuk Agent / Anggota

1. Pilih peran di atas (A/B/C/D/E), lalu buka `docs/RENCANA_KERJA_TIM.md` bagian 3 dan ambil task
   berstatus `[ ] TODO` sesuai kode peran kamu (mulai dari yang dependensinya sudah beres).
2. Baca file di task + `docs/ARSITEKTUR.md` sebelum mengubah kode. Kerjakan hanya file di kolom **File**.
3. Tandai status di `docs/RENCANA_KERJA_TIM.md`: `[~] DIKERJAKAN oleh <nama/agent>, <tanggal>` lalu
   `[x] SELESAI commit <sha>` setelah selesai.
4. Branch `feat/<ID>-slug` atau `fix/<ID>-slug` dari `main`, PR minimal 1 reviewer; perubahan tampilan
   wajib approve Juli (A, UI/UX) + screenshot 1440px & 390px; `php artisan test` lulus.
5. Jangan commit `.env`/kredensial; jangan ubah nilai status DB; jangan tambah Google OAuth; jangan ubah
   UI tanpa approve Juli.
