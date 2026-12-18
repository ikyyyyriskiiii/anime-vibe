# Ringkasan Peran Tim — AniVibe

Bacaan cepat sebelum ambil tugas. Detail lengkap per task ada di `docs/RENCANA_KERJA_TIM.md` bagian 3.

Kondisi terakhir: 113 test lulus (696 assertion), 14.228 anime, 0 judul kembar, 1.056 ber-`mal_id`
(1.107 sudah punya `tipe`/`studio`/`status_tayang`/`musim` lewat `anime:perkaya`).
`.env` lokal `ANILIST_FALLBACK` tidak diset (default aktif / `true`).

| Kode | Nama | Peran modul | Pegang bagian web | Backlog |
|---|---|---|---|---|
| A | Juli (H253600462) | Ketua / Integrator + UI/UX | Koordinasi tim, review PR, laptop demo, desain Figma + `public/css/app.css` | `A-1` s/d `A-8` |
| B | Nisa (H253600465) | CRUD & Validasi | Form CRUD anime/ulasan, modal Add to List, `old()`, flash/toast, konfirmasi hapus, error page, layout/partial/JS/CSS | `B-1` s/d `B-11` |
| C | Muhamad Riski Wagiman (H253600459) | Database + Integrasi API | Migration/model/relasi/seeder/ERD + service Guzzle Jikan/AniList, cache, auto-sync API ke tabel `anime` | `C-1` s/d `C-7` |
| D | Nabiel sahri (H253600451) | Keamanan | Auth login/register/logout, role, `RoleMiddleware`, Gate, 403, throttle, aturan validasi backend | `D-1` s/d `D-8` |
| E | Aril (H253600455) | File & API Sendiri | Upload poster & foto ulasan, `routes/api.php` + API Resource, README/docs, test, CI, deploy | `E-1` s/d `E-7` |

Juli pegang Ketua/Integrator sekaligus UI/UX (UI/UX tidak ada di tabel peran modul); C dobel peran
Database + Integrasi API sesuai aturan modul untuk kelompok 5 orang.

## A — Juli (H253600462) · Ketua / Integrator + UI/UX

Bagian: koordinasi & bagi tugas, approve PR (tampilan wajib), laptop demo + latihan presentasi, desain
Figma AniVibe, token/komponen `public/css/app.css` & `docs/DESIGN.md`.

Bisa dikerjakan: desain halaman Profil (`A-1`), desain field Notes modal (`A-2`), review toast (`A-3`),
daftar label bahasa UI final (`A-4`), audit aksesibilitas (`A-5`), desain skeleton beranda (`A-6`),
review PR (`A-7`), koordinasi ketua (`A-8`).

File untuk presentasi: `public/css/app.css`, `docs/DESIGN.md`, `docs/ARSITEKTUR.md`, Figma AniVibe.

## B — Nisa (H253600465) · CRUD & Validasi

Bagian: form master anime (`anime/_form`, `create`, `edit`), form/edit ulasan, modal Add to List,
tombol hapus + konfirmasi, `old()`, pesan validasi Bahasa Indonesia, flash/toast, halaman error,
layout Blade/partial/JS/CSS.

Bisa dikerjakan: restyle admin & ulasan (`B-1`), halaman 404/419/500 (`B-2`), focus trap modal (`B-3`),
hero pause (`B-4`), cache busting aset (`B-5`), toast AJAX My List (`B-6`), terapkan label bahasa (`B-7`),
bersihkan CSS mati (`B-8`), QA responsive (`B-9`), SEO/OG (`B-10`), skeleton beranda (`B-11`).

File untuk presentasi: `resources/views/anime/*.blade.php`, `resources/views/ulasan/`,
`resources/views/layouts/*`, `resources/views/errors/*`, `public/js/*`, `public/css/app.css`.

## C — Muhamad Riski Wagiman · Database + Integrasi API

Bagian: migration, model & relasi, seeder, ERD; `JikanService` (utama), `AniListService` (cadangan),
`AnimeApiService` + cache, auto-sync ke tabel `anime` (`simpanKatalog`), switch `ANILIST_FALLBACK`.
Catatan: Jikan timeout dari jaringan lokal, jangan tambah panggilan Jikan tanpa timeout pendek.

Bisa dikerjakan: gabung judul kembar (`C-1`), command `anime:perkaya` (`C-2`), verifikasi detail
Characters/Episodes (`C-3`), index DB (`C-4`), tangani Jikan lambat + cache gagal (`C-5`), filter API
`tipe`/`tahun` (`C-6`), regenerasi dump (`C-7`).

File untuk presentasi: `database/migrations/*`, `database/seeders/DatabaseSeeder.php`, `app/Models/*`,
`app/Services/*`, `config/services.php`, `AnimeController` (`home`, `index`, `simpanKatalog`).

## D — Nabiel sahri (H253600451) · Keamanan

Bagian: register/login/logout, throttle login, middleware `auth`, role admin/user, `RoleMiddleware`,
Gate `kelola-anime` & `kelola-ulasan`, `@can`, halaman 403, admin pengguna, validasi backend CRUD.

Sudah dikerjakan (`D-1` s/d `D-5`, 18 Des 2026, lokal): tautkan tombol edit ulasan (`D-1`), test CRUD kolom metadata baru (`D-2`), reset password fungsional via email broker (`D-3`), throttle + validasi Terms register (`D-4`), aturan 1 ulasan per user per anime + sanitasi (`D-5`).

Menunggu keputusan desain/label dari A: halaman Profil (`D-6`, tunggu `A-1`), catatan pribadi (`D-7`, tunggu `A-2`), label bahasa di controller (`D-8`, tunggu `A-4`).

File untuk presentasi: `AuthController.php`, `RoleMiddleware.php`, `AppServiceProvider.php`,
`UlasanController.php`, `AdminController.php`, `resources/views/errors/403.blade.php`.

## E — Aril (H253600455) · File & API Sendiri

Bagian: upload poster & foto ulasan (disk `public`, `storage:link`, hapus file lama), `routes/api.php`,
`AnimeApiController`, `AnimeResource`, `README.md`, dokumentasi, feature test, CI, deploy Railway.

Sudah selesai: CI GitHub Actions (`E-1`), Pint (`E-2`), verifikasi deploy (`E-4`), sinkron dokumentasi &
README (`E-5`), review kontrak API (`E-7`). Sisa: E2E test alur kritis (`E-3`), verifikasi responsive/a11y (`E-6`).

File untuk presentasi: `AnimeController.php` (bagian upload), `UlasanController.php` (upload foto),
`Api/AnimeApiController.php`, `Resources/AnimeResource.php`, `routes/api.php`, `README.md`,
`tests/Feature/`, `.github/workflows/`.

## Alur Kerja

1. Pilih peran, buka `docs/RENCANA_KERJA_TIM.md` bagian 3, ambil task `[ ] TODO` yang dependensinya beres.
2. Baca file di task + `docs/ARSITEKTUR.md`. Kerjakan hanya file di kolom **File**.
3. Tandai `[~] DIKERJAKAN oleh <nama>, <tanggal>` lalu `[x] SELESAI commit <sha>`.
4. Branch `feat/<ID>-slug` / `fix/<ID>-slug` dari `main`; PR minimal 1 reviewer, tampilan wajib approve
   Juli + screenshot 1440px & 390px; `php artisan test` lulus.
5. Jangan commit `.env`/kredensial; jangan ubah nilai status DB; jangan tambah Google OAuth.
