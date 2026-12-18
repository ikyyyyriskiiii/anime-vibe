# Rencana Kerja Tim — AniVibe

Dokumen ini dibuat supaya **agent milik tiap anggota tim bisa langsung memilih tugasnya sendiri**
tanpa perlu bertanya dulu ke pemilik proyek.

- Kondisi terakhir dicek: 18 Desember 2026, commit `45a7ad0`
- Test: `php artisan test` -> **113 test, 696 assertion, semua lulus**
- Peta teknis lengkap: `docs/ARSITEKTUR.md`

---

## 0. Untuk Agent: Baca Ini Dulu

1. Cari bagian **"3. Tugas per Orang"** sesuai pemilik agent kamu (A/B/C/D/E). Peran modul tiap orang dan posisinya ada di **bagian 2**.
2. Pilih satu task yang statusnya `[ ] TODO` (atau `[~]` kalau kamu melanjutkan tugas yang sudah setengah jalan). Cek kolom **Depends** dulu: kalau dependency belum selesai, pilih task lain.
3. Baca file yang disebut di task + bagian terkait di `docs/ARSITEKTUR.md` sebelum mengubah kode.
4. Kerjakan hanya file di kolom **File**. Jangan refactor file lain di luar scope task.
5. Jalankan **Verifikasi** di task. Minimal: `php artisan test` harus lulus dan halaman terkait dicek di 1440px & 390px tanpa horizontal scroll.
6. Setelah selesai: ubah status task di dokumen ini jadi `[x] SELESAI commit <sha>` (atau `[~] DIKERJAKAN <nama> <tanggal>` kalau belum selesai), lalu commit.
7. Laporkan singkat: apa yang diubah, hasil test, commit hash.

**Status yang dipakai:**

| Tanda | Arti |
|---|---|
| `[ ] TODO` | Belum dikerjakan, boleh diambil siapa saja sesuai peran |
| `[~] DIKERJAKAN oleh X, tanggal` | Sedang dikerjakan, jangan diambil orang lain tanpa koordinasi |
| `[x] SELESAI commit abc1234` | Sudah merge ke `main` |

**Larangan untuk agent:**

- Jangan commit `.env`, kredensial, atau data pribadi user.
- Jangan mengubah nilai status DB (`Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`, `Dibatalkan`) karena dipakai test dan logika auto-status.
- Jangan menambah Google OAuth (sudah dihapus atas keputusan pemilik produk).
- Jangan menghapus atau melemahkan test yang sudah ada; kalau perilaku memang berubah, sesuaikan test dan jelaskan di commit.
- Jangan mengubah tampilan/desain tanpa review Juli (A, UI/UX). Perubahan tampilan wajib lampirkan screenshot sebelum-sesudah.
- Jangan menjalankan perintah destruktif ke database produksi (`migrate:fresh`, `db:wipe`, dll). Untuk eksperimen DB pakai database terpisah.
- Jangan mengubah teks status/istilah desain yang sudah disepakati (Watching, Completed, Planning, On Hold, Dropped, label Sort, dll) kecuali task P1-04.

**Link cepat antar bagian:**

- [1. Ringkasan Kondisi](#1-ringkasan-kondisi)
- [2. Peran Modul & Posisi Tiap Anggota](#2-peran-modul--posisi-tiap-anggota)
- [3. Tugas per Orang](#3-tugas-per-orang)
- [4. Sudah Selesai (Jangan Dikerjakan Ulang)](#4-sudah-selesai-jangan-dikerjakan-ulang)
- [5. Alur Git & Review](#5-alur-git--review)
- [6. Definition of Done](#6-definition-of-done)
- [7. Catatan Teknis / Jebakan](#7-catatan-teknis--jebakan)
- [8. Cara Update Status](#8-cara-update-status)

---

## 1. Ringkasan Kondisi

Aplikasi web katalog anime ala MyAnimeList (Laravel 13 + Blade + MySQL + CSS/JS manual di `public/`).
Tampilan sudah mengikuti desain Figma AniVibe: Home, Catalog, Detail, My List, Modal Add to List, Sign In, Sign Up.

Angka nyata di database lokal (18 Des 2026, setelah `C-2`/`C-7`):

| Pengecekan | Hasil | Catatan |
|---|---|---|
| Total baris `anime` | 14.228 | semua punya poster (0 tanpa poster); 4 anime seeder sebelumnya kosong sudah diisi poster AniList |
| Baris dengan `mal_id` | 1.056 | naik dari 76 lewat `php artisan anime:perkaya`; sisanya 13.172 baris lama tanpa `mal_id` |
| Baris dengan `tipe` / `status_tayang` / `musim` / `studio` | 1.107 | naik dari 49 lewat `anime:perkaya`; badge format & filter Type/Status/Season di Catalog sudah berisi data untuk anime populer |
| Baris dengan `trailer_youtube_id` | 5.400 | sisanya tanpa tombol Watch Trailer |
| Judul kembar | 0 | 13 grup (14 baris) sudah digabung via `anime:gabung-duplikat`: Frieren #1/#16 -> #16878, FMA #6174 -> #3, NARUTO #3811 -> #16882, dll |
| Index tabel `anime` | `id`, `mal_id` (unik), `skor`, `tahun`, `tipe`, `status_tayang`, `musim` | migration `2026_12_17_000022_add_indexes_for_catalog`; `user_anime(user_id,status)`, `ulasan(anime_id)` |
| users / user_anime / ulasan | 2 / 7 / 0 | data demo lokal |
| Test | 113 lulus (696 assertion) | PHPUnit, SQLite in-memory |
| CI / E2E test | CI GitHub Actions sudah jalan (workflow `CI`: jobs `tests` + `lint` Pint); alur kritis diuji lewat feature test HTTP (`AlurKritisTest`) | `.github/workflows/ci.yml`; `tests/Feature/AlurKritisTest.php` |
| Deploy online | Aktif di https://anivibe.up.railway.app | Auto-deploy tiap push ke `main`; healthcheck `/up` |

**Kondisi API saat ini:**

- Jikan = utama, AniList = cadangan otomatis.
- Ada switch `ANILIST_FALLBACK` di `.env` / `config/services.php`. Saat ini `.env` lokal tidak menyetel variabel itu sehingga berlaku default `true` (AniList cadangan aktif); `phpunit.xml` dan `.env.example` juga `true`. Set `ANILIST_FALLBACK=false` bila ingin mode Jikan saja.
- Dari jaringan mesin lokal, Jikan tidak menjawab (timeout). `C-5` sudah menurunkan `JIKAN_TIMEOUT` default ke 5 dtk dan meng-cache kegagalan 60 dtk (`AnimeApiService::ingat`), jadi request berikutnya tidak menunggu lagi; `ANILIST_FALLBACK=true` (default) otomatis fallback ke AniList. Detail tetap timeout 4 dtk lalu fallback AniList.
- Kalau mengubah `.env` lokal: jalankan `php artisan config:clear`.

---

## 2. Peran Modul & Posisi Tiap Anggota

Acuan: modul **"Panduan Proyek Akhir Pemrograman Web Lanjut" bagian 1 (Gambaran dan Aturan Main Peran)**.
Modul membagi 6 peran: Ketua/integrator (P1-P3), Database (P4-P5), Integrasi API (P13 + Tutorial Guzzle),
CRUD & validasi (P6-P7), Keamanan (P9-P10), File & API sendiri (P11-P12).

Tim kita 5 orang: **Juli memegang Ketua / Integrator sekaligus UI/UX Designer** (UI/UX tidak ada di
tabel peran modul, dipakai karena tampilan web mengikuti desain Figma). Empat orang lain mengisi sisa
peran modul. Sesuai aturan modul ("satu orang boleh memegang dua peran jika kelompok berisi 5 orang"),
C memegang dua peran (Database + Integrasi API). Total 6 peran modul terbagi ke 5 orang:

| Kode | Nama | Peran modul | Materi acuan | Alasan berdasarkan kondisi web sekarang |
|---|---|---|---|---|
| **A** | **Juli** (H253600462) | **Ketua / Integrator** + UI/UX Designer | P1-P3 | Sebagai ketua: koordinasi pembagian tugas, memantau status di dokumen ini, review & approve semua PR (khusus tampilan wajib approve Juli), memimpin latihan demo dan menyiapkan laptop demo. Sebagai UI/UX: desain Figma seluruh halaman dan review visual. Teknis layout Blade & merge dibantu B |
| **B** | **Nisa** (H253600465) | **CRUD & Validasi** | P6-P7 | Semua form & interaksi CRUD ada di Blade/JS miliknya: form master admin (`_form`, create/edit), form/edit ulasan, modal Add to List, tombol hapus + konfirmasi, flash/toast, halaman error. Layout Blade/partial/JS/CSS juga di tangan B (bantuan teknis untuk ketua) |
| **C** | **Muhamad Riski Wagiman** (H253600459) | **Database + Integrasi API** (2 peran) | P4-P5, P13 | Kondisi data: 14.228 anime, 0 judul kembar, 1.056 ber-`mal_id`/1.107 ber-metadata hasil `anime:perkaya`, index sudah ditambah. Service Guzzle (Jikan + fallback AniList) + cache sudah ada dan perlu dirawat. Dua peran ini paling pas digabung di C |
| **D** | **Nabiel sahri** (H253600451) | **Keamanan** | P9-P10 | Login/register/logout, role admin/user, middleware `role`, Gate `kelola-anime`/`kelola-ulasan`, halaman 403 sudah jalan; sisanya reset password, throttle register, validasi terms, aturan ulasan. D juga membantu B di sisi backend untuk validasi CRUD (pesan Bahasa Indonesia, aturan validasi) |
| **E** | **Aril** (H253600455) | **File & API Sendiri** | P11-P12 | Upload poster + foto ulasan, `storage:link`, endpoint `/api/anime` + `/api/anime/{anime}` + `AnimeResource` sudah ada; README, dokumentasi endpoint, test/deploy (bonus) = tanggung jawab E |

### Yang harus dijelaskan tiap orang saat presentasi / tanya jawab

Modul: "dosen dapat menunjuk anggota secara acak untuk menjelaskan bagian yang dipegangnya". Jadi tiap
orang wajib membaca file berikut sebelum demo:

| Kode | Bagian yang dijelaskan | File kode yang harus dikuasai |
|---|---|---|
| **A (Juli)** | Sebagai ketua: alur kerja tim & git, pembagian tugas, status backlog, alur demo 15 menit, laptop demo. Sebagai UI/UX: desain & tampilan (token warna/font, komponen kartu/dropdown/modal/toast/animasi, mengapa tampilan seperti Figma, screenshot) | `public/css/app.css`, `docs/DESIGN.md`, Figma AniVibe, `docs/screenshots/`, `docs/ARSITEKTUR.md` bagian 8 |
| **B** | CRUD & validasi tampilan: form master anime (`create`/`edit`/`_form`), `old()`, error dekat field, konfirmasi hapus, flash/toast, modal Add to List & form My List, halaman error; ditambah struktur layout Blade (`layouts/app`, `_navbar`, partial) dan seluruh JS/CSS | `resources/views/anime/_form.blade.php`, `create/edit`, `mylist.blade.php`, `_modal-tambah.blade.php`, `ulasan/_form.blade.php`, `ulasan/edit.blade.php`, `errors/*`, `layouts/*`, `public/js/*`, `public/css/app.css` |
| **C** | Skema database & relasi (ERD: `users` 1-n `user_anime` n-1 `anime`, `users` 1-n `ulasan` n-1 `anime`), migration, model, seeder, eager loading `with()`; Service Guzzle (`JikanService`, `AniListService`, `AnimeApiService`), `.env`/`config/services.php`, timeout, try/catch `GuzzleException`, cache `Cache::remember`, alur API ke database (`simpanKatalog`, `katalogMusimBerjalan`, `detailTambahan`), switch `ANILIST_FALLBACK` | `database/migrations/*`, `database/seeders/DatabaseSeeder.php`, `app/Models/*`, `app/Services/*`, `config/services.php`, `app/Http/Controllers/AnimeController.php` (bagian `home`, `index`, `katalogMusimBerjalan`, `simpanKatalog`) |
| **D** | Keamanan: register/login/logout, `role` middleware, Gate `kelola-anime` & `kelola-ulasan`, `@can`, halaman 403, throttle, aturan reset password; ditambah aturan validasi backend CRUD (pesan Bahasa Indonesia, `old()`, aturan foto/rating) | `app/Http/Controllers/Auth/AuthController.php`, `app/Http/Middleware/RoleMiddleware.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/UlasanController.php`, `app/Http/Controllers/AdminController.php`, `errors/403.blade.php` |
| **E** | File & storage: upload poster (form master) + foto ulasan, validasi tipe/ukuran, hapus file lama; API sendiri: `routes/api.php`, `AnimeApiController`, `AnimeResource`, status 200/404 JSON; README (anggota + peran, API + tautan, langkah instalasi, akun uji, daftar endpoint), feature test, CI/deploy bonus | `app/Http/Controllers/AnimeController.php` (`store`/`update`/`destroy` bagian upload), `app/Http/Controllers/UlasanController.php` (upload foto), `app/Http/Controllers/Api/AnimeApiController.php`, `app/Http/Resources/AnimeResource.php`, `routes/api.php`, `README.md`, `tests/Feature/`, `.github/workflows/` |

### Kesesuaian fitur wajib modul dengan kondisi web

| No | Fitur wajib modul | Status sekarang | Penanggung jawab |
|---|---|---|---|
| 1 | MVC, routing, named route (tanpa closure) | Sudah: semua halaman lewat controller, semua link `route()` | B |
| 2 | Blade layout & partial (`@yield`, navbar partial, `_form` dipakai ulang) | Sudah: `layouts/app`, `_navbar`, `_toast`, `anime/_card`, `anime/_form`, `anime/_modal-tambah` | A (ketua memastikan) + B (teknis) |
| 3 | Migration & seeder: min 4 tabel, 3 FK, akun tiap role | Sudah: `users`, `anime`, `user_anime` (2 FK), `ulasan` (2 FK); seeder admin + user | C |
| 4 | Model & relasi `hasMany`/`belongsTo`, `with()` tanpa N+1 | Sudah: `User/Anime/Ulasan/UserAnime`, eager loading di `myList`/`home`/`show`/`ApiController` | C |
| 5 | CRUD minimal 3 entitas + validasi + `old()` + flash + konfirmasi hapus | Sudah: anime (admin), `user_anime` (tambah/edit/hapus via modal & My List), ulasan (tambah/edit/hapus); edit ulasan sudah ditautkan (`D-1`) | B (form) + D (validasi backend) |
| 6 | Autentikasi register, login, logout; halaman olah data wajib login | Sudah: `AuthController`, middleware `auth`, throttle login | D |
| 7 | Otorisasi 2 role, middleware role, minimal 1 Gate/`@can` | Sudah: role `admin`/`user`, `RoleMiddleware`, Gate `kelola-anime`, `kelola-ulasan`, halaman 403 | D |
| 8 | Upload file + validasi tipe/ukuran, disk public, hapus file lama | Sudah: poster di form master, foto di ulasan, `storage:link` | E |
| 9 | REST API sendiri min 2 GET + API Resource + 200/404 | Sudah: `GET /api/anime`, `GET /api/anime/{anime}`, `AnimeResource`/`UlasanResource`, 404 JSON | E |
| 10 | Konsumsi API publik lewat Guzzle di Service, URL `.env` + `config/services.php`, timeout, try/catch, pesan ramah | Sudah: `JikanService` (utama) + `AniListService` (cadangan, switch `ANILIST_FALLBACK`), `config/services.php`, timeout, catch `GuzzleException`, pesan Indonesia saat gagal | C |
| 11 | Alur "API ke database" lalu diolah (catatan, kategori, status, foto, dll.) | Sudah berjalan: search Jikan mengisi form master + auto-sync Catalog (`simpanKatalog`), olahan di `user_anime` (status, skor, progres, favorit) & ulasan (rating, komentar, foto). Catatan pribadi masih perlu diputuskan (`A-2`/`D-7`) | C + D |
| Bonus | Cache `Cache::remember`, feature test, deploy online | Cache sudah (+3), 102 test lulus (+4), deploy online aktif di Railway (+3) | C / E |

Catatan kepatuhan lain dari modul:

- Laravel yang dipakai proyek: **Laravel 12.77.0**, PHP `^8.2` -> sesuai modul (Laravel 11/12, PHP 8.2+).
- API utama yang didaftarkan di modul: **Jikan** (ada di daftar Bagian 2 modul). AniList hanya cadangan otomatis; kalau dosen bertanya, jelaskan bahwa Jikan tetap utama dan AniList cadangan saat Jikan gagal/timeout (bisa dimatikan lewat `ANILIST_FALLBACK=false`).
- Modul meminta data contoh + akun uji siap di laptop demo agar tidak bergantung internet: pastikan sebelum demo DB lokal sudah terisi dan minimal 1 akun admin + 1 akun user dengan sandi yang diketahui tim (jangan taruh sandi di repo; catat di dokumen offline).

---

## 3. Tugas per Orang

Format tiap task:

- **Status**, **Depends**, **File**, **Kerjakan**, **Verifikasi**, **Selesai jika**, **Estimasi**

### A — Juli (H253600462) · UI/UX Designer + Ketua / Integrator — peran modul: Ketua / Integrator (P1-P3)

A adalah Juli: ketua tim sekaligus UI/UX Designer (pemilik produk). Sebagai ketua, Juli tidak menulis
kode aplikasi; tanggung jawabnya: koordinasi pembagian tugas mingguan, memantau status backlog di
dokumen ini, me-review & approve semua PR (perubahan tampilan wajib approve Juli), memimpin latihan
demo, dan menyiapkan laptop demo. Sebagai UI/UX: desain Figma, spec/daftar temuan di dokumen ini,
dan review PR tampilan. Agent yang mendampingi Juli boleh membantu menyiapkan spec/cek kontras,
tapi keputusan akhir desain tetap di Juli. Teknis layout Blade & merge dibantu B.

#### `A-1` Desain halaman Profil / Pengaturan akun (P1-02)
- Status: `[x] SELESAI` — spec lengkap di `docs/SPESIFIKASI_DESAIN_A.md` (frame Figma menyusul)
- Depends: -
- File / output: frame Figma baru + catat link/spec di dokumen ini
- Kerjakan: desain halaman profil (ubah nama, ganti kata sandi, info akun), tombol masuk di dropdown akun navbar, state error/sukses validasi.
- Selesai jika: frame siap dipakai developer (desktop 1440 + mobile 390), semua state (default, error, sukses) ada.
- Est: 3 jam
- Setelah selesai: aktifkan `D-6` (implementasi halaman profil).

#### `A-2` Desain field Notes di modal Add to List (P1-03)
- Status: `[x] SELESAI` — keputusan: Notes masuk modal, textarea 2 baris (spec di `docs/SPESIFIKASI_DESAIN_A.md`)
- Depends: -
- File / output: frame Figma modal Add to List versi dengan field "Notes" (atau keputusan resmi kalau catatan cukup tampil di detail)
- Kerjakan: putuskan apakah catatan pribadi masuk modal (textarea) atau hanya tampil di halaman detail; desain state-nya.
- Selesai jika: keputusan tertulis di dokumen ini + desain final untuk developer.
- Est: 1 jam
- Setelah selesai: aktifkan `D-7`.

#### `A-3` Review desain toast & mini-interaction My List (P1-05)
- Status: `[x] SELESAI` — toast existing dinyatakan cocok dengan DESIGN.md; spec toast My List di `docs/SPESIFIKASI_DESAIN_A.md`
- Depends: -
- File / output: catatan review / Figma
- Kerjakan: komponen toast sudah ada di kode (`layouts/_toast.blade.php`, `.toast` di `public/css/app.css`) untuk flash login/logout. Cek apakah style-nya sudah cocok dengan bahasa desain, lalu tentukan spec toast untuk aksi My List (stepper progres & favorit) termasuk state sukses/gagal.
- Selesai jika: A menyatakan toast existing OK atau menuliskan perubahan yang diminta untuk `B-6`.
- Est: 1 jam

#### `A-4` Tetapkan daftar label bahasa UI final (P1-04)
- Status: `[x] SELESAI` — revisi: semua teks UI bahasa Indonesia (istilah teknis seperti format/musim/genre tetap Inggris); tabel label di bagian 8 dan `docs/SPESIFIKASI_DESAIN_A.md`
- Depends: -
- File / output: tabel label final ditulis di dokumen ini (bagian bawah) atau Figma
- Kerjakan: desain memakai bahasa Inggris (Watching, Episodes, Synopsis), tapi masih ada teks Indonesia: "Ulasan", "Lanjut menonton", "Favorit", "Catatan", "Tidak ada anime ditemukan", flash "Berhasil masuk.", "Berhasil keluar.", "Disimpan ke My List.", dll. Tentukan label final untuk tiap teks (Inggris semua, atau Indonesia semua untuk halaman tertentu).
- Selesai jika: daftar final ditulis; `B-7` dan `D-8` bisa langsung mengikuti tanpa bertanya.
- Est: 2 jam

#### `A-5` Audit aksesibilitas tampilan (P2-04)
- Status: `[x] SELESAI` — temuan kontras/ukuran target/label di `docs/SPESIFIKASI_DESAIN_A.md` (3 temuan utama: `--text-disabled` 2.05-2.54:1 gagal AA, target sentuh < 44px, aria-invalid belum konsisten)
- Depends: -
- File / output: daftar temuan di dokumen ini
- Kerjakan: cek kontras (catatan: `--text-disabled #4b5563` di atas `#0f0f0f` rendah untuk teks penting), urutan heading, label form, alt gambar, ukuran target sentuh, fokus terlihat. Sudah beres: `:focus-visible`, `prefers-reduced-motion`.
- Selesai jika: daftar temuan konkret (halaman, elemen, nilai kontras) siap dikerjakan B.
- Est: 3 jam

#### `A-6` Desain loading state beranda (P2-06)
- Status: `[x] SELESAI` — spec skeleton hero + kartu In Season + baris Top Anime di `docs/SPESIFIKASI_DESAIN_A.md`
- Depends: -
- File / output: frame Figma / spec
- Kerjakan: desain skeleton loading untuk hero + kartu In Season saat data API belum siap (kondisi saat ini bisa menunggu 4-10 dtk).
- Selesai jika: spec skeleton siap untuk `B-11`.
- Est: 2 jam

#### `A-7` Review PR tampilan (rutin)
- Status: `[~] berjalan`
- Depends: -
- Kerjakan: setiap PR yang mengubah UI wajib di-approve Juli (A) sebelum merge; pastikan ada screenshot 1440px & 390px (lihat bagian 5).

#### `A-8` Koordinasi ketua: pantau backlog & latihan demo (rutin)
- Status: `[~] berjalan`
- Depends: -
- Kerjakan: sebagai ketua tim: cek status task di dokumen ini minimal tiap hari (pastikan tidak ada yang menganggur/menumpuk di satu orang), bantu selesaikan konflik branch/merge dengan B, siapkan laptop demo (DB terisi, akun admin + user diketahui tim, internet cadangan/DB lokal cukup), pimpin latihan presentasi 15 menit sesuai pembagian di bagian 2.

---

### B — Nisa (H253600465) · Frontend Developer (Blade / CSS / JS) — peran modul: CRUD & Validasi (P6-P7)

Tanggung jawab peran modul: CRUD entitas lokal, validasi, pesan Bahasa Indonesia, flash, konfirmasi hapus. Di kode: form & interaksi CRUD (form master admin, form/edit ulasan, modal Add to List, tombol hapus + konfirmasi, flash/toast, halaman error), plus layout Blade/partial/JS/CSS dan bantuan teknis merge untuk ketua (lihat bagian 2).

#### `B-1` Restyle halaman admin & ulasan (P0-04)
- Status: `[x] SELESAI` (halaman admin, ulasan edit, dan 403 dibungkus `.container` seperti halaman lain)
- Depends: -
- File: `resources/views/anime/_form.blade.php`, `resources/views/anime/create.blade.php`, `resources/views/anime/edit.blade.php`, `resources/views/admin/pengguna.blade.php`, `resources/views/ulasan/_form.blade.php`, `resources/views/ulasan/edit.blade.php`, `public/css/app.css`
- Kerjakan: form master admin, tabel pengguna admin, dan form/edit ulasan masih memakai class lama/style generik. Samakan dengan token & komponen yang sudah ada (`.panel`, `.field`, `.btn`, `.page-head`, `.breadcrumb`).
- Verifikasi: `php artisan test`; buka `/anime/create` (pakai akun admin), `/admin/pengguna`, `/ulasan/{id}/edit` di 1440px & 390px; tidak ada horizontal scroll.
- Selesai jika: tampilan konsisten dengan halaman lain dan seluruh test lulus.
- Est: 5 jam

#### `B-2` Halaman error 404 / 419 / 500 (P0-05)
- Status: `[x] SELESAI` (`resources/views/errors/404.blade.php`, `419.blade.php`, `500.blade.php` berdesain AniVibe)
- Depends: -
- File: `resources/views/errors/404.blade.php` (baru), `419.blade.php`, `500.blade.php`; acuan `resources/views/errors/403.blade.php`
- Kerjakan: buat halaman error berdesain AniVibe (judul Bebas Neue, pesan, tombol kembali ke Home). Jangan menampilkan stack trace di produksi.
- Verifikasi: akses URL acak `http://127.0.0.1:8125/xyz-tidak-ada` -> 404 berdesain; cek `php artisan test`.
- Selesai jika: halaman 404 muncul dengan layout AniVibe dan tombol Home berfungsi.
- Est: 2 jam

#### `B-3` Focus trap modal Add to List + kembalikan fokus (P1-06)
- Status: `[x] SELESAI` (Tab/Shift+Tab berputar di dalam modal, fokus kembali ke tombol pemicu saat ditutup)
- Depends: -
- File: `public/js/add-to-list.js`
- Kerjakan: saat modal terbuka, Tab/Shift+Tab harus berputar di dalam modal (jangan keluar ke halaman); saat ditutup (Esc / Cancel / close / backdrop), fokus kembali ke tombol `[data-add-anime]` yang membukanya. Escape dan `aria-labelledby` sudah ada.
- Verifikasi: uji keyboard manual: buka modal dengan Enter, Tab sampai ujung tidak keluar modal, Esc tutup dan fokus kembali ke tombol pemicu.
- Selesai jika: perilaku keyboard di atas berjalan tanpa error konsol.
- Est: 3 jam

#### `B-4` Hero slider: pause saat hover & tab tidak aktif (P1-07, sisa)
- Status: `[x] SELESAI` (reduced-motion + stagger `cab6e0f`; pause hover, `visibilitychange`, dan skip autoplay saat reduced-motion ada di `public/js/home.js`)
- Depends: -
- File: `public/js/home.js`
- Kerjakan: autoplay 7 detik sudah ada. Tambahkan: pause saat kursor di atas hero (mouseenter/mouseleave), pause saat `document.hidden` (visibilitychange), lanjutkan rotasi setelah hover selesai. Jangan aktifkan autoplay kalau `prefers-reduced-motion: reduce` (saat ini CSS mematikan animasi, tapi JS timer masih jalan; skip di JS juga).
- Verifikasi: cek di browser: hover hero -> slide berhenti; pindah tab lalu kembali -> timer lanjut; reduced motion -> tidak ada rotasi otomatis.
- Selesai jika: ketiga perilaku tersebut bekerja.
- Est: 2 jam

#### `B-5` Cache busting aset CSS/JS (P1-09)
- Status: `[x] SELESAI` (directive Blade `@assetVersi('...')` menambah `?v=<filemtime>`, dipakai di semua view)
- Depends: -
- File: `app/Providers/AppServiceProvider.php`, `resources/views/layouts/app.blade.php`, view lain yang memakai `asset('css/...')` / `asset('js/...')`
- Kerjakan: `asset('css/app.css')` belum punya versi sehingga browser bisa memakai CSS/JS lama setelah deploy. Buat Blade directive/helper (mis. `@assetVersi('css/app.css')` yang menambahkan `?v=<filemtime>`) dan pakai di semua view yang memuat `public/css/app.css` dan `public/js/*.js` (cari dengan `grep -rn "asset('css\|asset('js" resources/views`).
- Verifikasi: HTML yang dirender memuat `app.css?v=...`; `php artisan test`.
- Selesai jika: semua aset lokal memakai query versi dan test lulus.
- Est: 2 jam

#### `B-6` Toast untuk aksi AJAX My List (P1-05, sisa)
- Status: `[x] SELESAI` (`window.tampilkanToast()` di `toast.js`, dipakai `my-list.js` untuk progres & favorit, termasuk pesan gagal)
- Depends: `A-3` (review style) — boleh mulai setelah A-3 atau kalau A-3 belum, pakai style toast existing
- File: `public/js/my-list.js`, mungkin `public/js/toast.js` (tambahkan fungsi global `window.tampilkanToast(pesan, tipe)`)
- Kerjakan: stepper progres & tombol favorit saat ini gagal diam-diam (`catch(function () {})`). Tambah toast "Progress tersimpan" / "Ditambahkan ke favorit" dan pesan gagal "Gagal menyimpan, coba lagi" (pakai komponen toast yang sudah ada, jangan bikin style baru).
- Verifikasi: klik stepper -> toast sukses muncul lalu hilang; matikan jaringan (DevTools offline) -> toast error muncul; `php artisan test`.
- Selesai jika: feedback sukses & gagal terlihat dan tidak merusak layout.
- Est: 2 jam

#### `B-7` Terapkan label bahasa UI final (P1-04)
- Status: `[x] SELESAI` (semua label view, JS, dan teks terkait sudah bahasa Indonesia; istilah teknis tetap Inggris)
- Depends: `A-4`
- File: semua `resources/views/` yang terdampak, `tests/Feature/` yang mengecek teks
- Kerjakan: ikuti tabel label final dari A-4. Jangan ubah nilai DB / konstanta status di PHP; ini hanya teks tampilan.
- Verifikasi: `php artisan test`; grep teks lama untuk memastikan tidak ada sisa yang terlewat.
- Selesai jika: tidak ada campuran bahasa yang tidak disengaja, test disesuaikan.
- Est: 2 jam

#### `B-8` Bersihkan CSS mati (P2-01)
- Status: `[x] SELESAI` (`.pill-select`, `.thumb-empty`, `.card-poster-empty`, `.auth-or` dihapus)
- Depends: -
- File: `public/css/app.css`
- Kerjakan: cek selector yang sudah tidak dipakai di Blade/JS, misalnya `.pill-select`, `.thumb-empty`, `.card-poster-empty`, `.auth-or`, `.card-poster-empty`, lalu hapus. JANGAN hapus `.alert` / `.alert-error` karena masih dipakai halaman auth dan form validasi. Cek dulu dengan `grep -rn "<nama-class>" resources/views public/js` sebelum menghapus.
- Verifikasi: `php artisan test`; cek visual halaman utama tetap normal.
- Selesai jika: tidak ada selector yatim dan tidak ada class Blade yang kehilangan style.
- Est: 2 jam

#### `B-9` QA responsive menyeluruh (P2-03)
- Status: `[x] SELESAI` (7 halaman: `/`, `/anivibe`, `/anime/{id}`, `/masuk`, `/daftar`, `/profil`, `/my-list` dicek di 360/390/768/1024/1440px lewat CDP; `scrollWidth - innerWidth` = 0 semua, tidak ada elemen melebar keluar layar; screenshot bukti lengkap 13 file di `docs/screenshots/`)
- Depends: -
- File: `public/css/app.css`, view terkait
- Kerjakan: cek semua halaman di 360px, 390px, 768px, 1024px, 1440px: tidak boleh ada horizontal scroll, tombol nyaman disentuh, tabel admin tidak merusak layout. Simpan screenshot bukti di `docs/screenshots/` (buat folder jika belum ada).
- Verifikasi: cek otomatis `document.documentElement.scrollWidth > window.innerWidth` di tiap halaman untuk 390px.
- Selesai jika: semua halaman lolos di kelima ukuran.
- Est: 3 jam

#### `B-10` Meta SEO & OpenGraph (P2-05)
- Status: `[x] SELESAI` (meta description, canonical, OpenGraph/Twitter card di detail/beranda; `sitemap.xml` dinamis di `HalamanController@sitemap`, `robots.txt` menunjuk sitemap, ada test)
- Depends: -
- File: `resources/views/layouts/app.blade.php`, `resources/views/anime/show.blade.php`, view lain
- Kerjakan: meta description per halaman, OpenGraph/Twitter card (di detail pakai poster + judul + skor), canonical URL, `sitemap.xml` & `robots.txt` (robots sudah ada, cek isinya).
- Verifikasi: lihat source HTML halaman detail memuat og:title/og:image; `php artisan test`.
- Selesai jika: tag muncul benar di beranda, catalog, detail.
- Est: 3 jam

#### `B-11` Skeleton / loading state beranda (P2-06)
- Status: `[x] SELESAI` (beranda langsung render skeleton `anime/_home-skeleton`; JS `home.js` fetch `/beranda/season` (`AnimeController@season` -> partial `anime/_home-season`) lalu ganti skeleton; bila gagal pakai `<template id="season-fallback">`; hero slider di-init ulang setelah injeksi. Cek browser: skeleton hilang, 6 kartu + hero terisi, request season 200)
- Depends: `A-6`
- File: `resources/views/anime/home.blade.php`, `public/css/app.css`, `app/Http/Controllers/AnimeController.php` (jika perlu)
- Kerjakan: ikuti desain A-6. Catatan: saat ini beranda menunggu panggilan API (bisa 4-10 dtk) sebelum merender. Opsi termudah: render halaman dulu, tampilkan skeleton di area kartu lalu isi via request/JS, atau tampilkan data lokal lebih dulu.
- Verifikasi: dengan `ANILIST_FALLBACK=false` (Jikan timeout) beranda tetap menampilkan sesuatu < 1 dtk.
- Selesai jika: tidak ada layar putih menunggu API.
- Est: 4 jam

---

### C — Backend Data & API (Muhamad Riski Wagiman, H253600459) — peran modul: Database (P4-P5) + Integrasi API (P13)

Tanggung jawab peran modul: ERD, migration, model, relasi, seeder data contoh & akun uji; Service class Guzzle, halaman pencarian data API, alur simpan API ke database (lihat bagian 2).

#### `C-1` Gabungkan judul kembar & cegah duplikat baru (P0-01)
- Status: `[x] SELESAI` (sudah di main)
- Depends: -
- File: `app/Console/Commands/GabungDuplikatAnime.php`, `app/Http/Controllers/AnimeController.php` (`simpanKatalog`, `cariKembarTanpaMalId`), `tests/Feature/GabungDuplikatTest.php`
- Hasil: command `php artisan anime:gabung-duplikat {--dry-run}` menggabung 13 grup duplikat (14 baris dihapus, keeper = baris ber-`mal_id`; field kosong keeper diisi dari duplikat; `user_anime`/`ulasan` dipindah, bentrok user diambil yang `updated_at` lebih baru). `simpanKatalog()` kini mencocokkan `mal_id` lalu judul/alternatif (case-insensitive, tahun sama, `mal_id` NULL) sebelum membuat baris baru. Test `GabungDuplikatTest` (4 test) lulus; total 64 test lulus. Data lokal: 14.227 anime, 0 judul kembar.

#### `C-2` Command `anime:perkaya` (P0-02)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `C-1` (disarankan selesai dulu supaya tidak menimpa baris keeper)
- File: `app/Console/Commands/PerkayaAnimeKatalog.php`, `app/Services/AniListService.php`, `tests/Feature/PerkayaKatalogTest.php`
- Hasil: `php artisan anime:perkaya {--limit=50} {--sleep=1}`. Strategi 2 pass: (1) crawl halaman AniList urut skor 50 anime per request (1 poin kuota per halaman), (2) sisa yang tak muncul dicari per 10 judul sekaligus (`AniListService::cariBanyak`), lalu `cari()` 8 kandidat sebagai cadangan. Hanya mengisi kolom kosong (`mal_id` 0 juga dianggap kosong), tidak menimpa data yang ada, tidak memakai `mal_id` milik baris lain. `AniListService::post()` retry setelah `Retry-After` bila kena 429 (kuota AniList 30 poin/menit). Test mock `AniListService` (6 test). Hasil lokal: 1.056 baris ber-`mal_id`, 1.107 ber-`tipe`/`status_tayang`/`musim`/`studio` (dari 49).
- Kerjakan:
  - 14.151 baris belum punya `mal_id` dan hanya 49 baris punya `tipe`/`status_tayang`/`musim`/`studio`.
  - Buat command yang mengisi `mal_id`, `tipe`, `status_tayang`, `musim`, `studio`, `trailer_youtube_id` yang kosong lewat AniList (search judul, GraphQL `Page(perPage:1, media(search...))` atau `Media(search:...)`), dengan opsi `--limit`, `--sleep` (default 1-2 dtk agar tidak kena rate limit), bisa dijalankan ulang (resume, jangan timpa data yang sudah ada), laporkan progres.
  - Jangan pakai Jikan untuk bulk (timeout dari jaringan lokal); AniList lebih stabil. Untuk test pakai `Http::fake()`.
  - Tambah test dengan Http::fake untuk memastikan mapping kolom benar.
- Verifikasi: jalankan `php artisan anime:perkaya --limit=50`; cek query `tipe IS NOT NULL` naik; minimal 1.000 anime teratas punya `tipe` & `studio` setelah dijalankan penuh; `php artisan test`.
- Selesai jika: badge format di kartu & filter Type/Status/Season di Catalog berisi data; test lulus.
- Est: 6 jam

#### `C-3` Verifikasi detail Characters + judul episode setelah C-2 (P0-03)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `C-2` (dan `C-1` agar tidak dobel)
- File: `app/Services/AnimeApiService.php`, `tests/Feature/FigmaDesainTest.php`
- Hasil: `detailTambahan(52991, 28)` live dari mesin lokal: Jikan timeout -> fallback AniList -> 6 karakter (dengan `foto` URL gambar) + 28 episode berjudul (`Episode 1 - The Journey's End`), lalu panggilan kedua 6 ms dari cache `api.detail.v2.{malId}.{total}`. Fallback generate `Episode N` saat API gagal sudah tercakup test `FigmaDesainTest` (lulus).
- Est: 2 jam

#### `C-4` Index database (P1-08)
- Status: `[x] SELESAI` (sudah di main)
- Depends: -
- File: `database/migrations/2026_12_17_000022_add_indexes_for_catalog.php`
- Hasil: index `anime(skor)`, `anime(tahun)`, `anime(tipe)`, `anime(status_tayang)`, `anime(musim)`, `user_anime(user_id, status)`, `ulasan(anime_id)` (index FK `anime_id` sudah otomatis di MySQL; migration cek `Schema::hasIndex` agar aman di SQLite). `php artisan migrate --force` jalan di lokal; `EXPLAIN SELECT ... WHERE tipe='TV' ORDER BY skor` memakai `anime_tipe_index`; `WHERE tipe='TV' AND tahun=2023` memakai index merge (`anime_tipe_index` + `anime_tahun_index`). Search judul tetap `LIKE %q%` (belum FULLTEXT).
- Est: 3 jam

#### `C-5` Tangani Jikan lambat/mati dengan rapi (P1-13)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `C-4` tidak wajib
- File: `app/Services/AnimeApiService.php`, `config/services.php`, `.env.example`, `tests/Feature/PerkayaKatalogTest.php`
- Hasil: default `JIKAN_TIMEOUT` diturunkan dari 10 ke 5 (`config/services.php` + `.env.example`; `halamanCepat` tetap timeout 4 dtk). `AnimeApiService::ingat()` menyimpan kegagalan (`null`) sebagai `false` di cache selama **60 detik** untuk `berjalan()` dan `cari()`, hasil sukses tetap di-cache sesuai TTL (6 jam / 10 menit); `ANILIST_FALLBACK=true` tetap fallback ke AniList. Test: mock Jikan `null` dipanggil sekali saja untuk 2 panggilan `cari()`/`berjalan()`.
- Est: 3 jam

#### `C-6` Filter API `tipe`/`tahun` + dokumentasi REST API (P1-10)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `C-2` (supaya datanya ada)
- File: `app/Http/Controllers/Api/AnimeApiController.php`, `tests/Feature/ApiTest.php`, `README.md`
- Hasil: `/api/anime` menerima `?tipe=`, `?tahun=`, `?status_tayang=` (selain `q`, `genre`, `per_page`). Test baru `ApiTest`: filter tipe+tahun dan status_tayang. README: tabel endpoint diperbarui + contoh response nyata `GET /api/anime?tipe=TV&tahun=2023&per_page=1`. Dicek live: `HTTP 200` dengan data terfilter.
- Est: 2 jam

#### `C-7` Regenerasi dump katalog (P2-11)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `C-1`, `C-2`
- File: `database/data/anime_katalog.sql`, `README.md`, `docs/ARSITEKTUR.md`
- Hasil: dump ditulis ulang dari database lokal: 14.224 baris, 14 kolom (termasuk `tipe,status_tayang,musim,studio`), ~10,9 MB, 4 judul seeder tidak dimasukkan. Diuji di database terpisah (`anime_vibe_cleancheck`, lalu dihapus): `migrate --seed` + `anime:import-katalog` -> 14.228 anime, 0 judul kembar, 0 `mal_id` ganda, 1.107 ber-`tipe`; 4 judul seeder tetap benar dari seeder. Angka dokumentasi diperbarui.
- Est: 3 jam

---

### D — Nabiel sahri (H253600451) · Backend Auth, Admin & Ulasan — peran modul: Keamanan (P9-P10)

Tanggung jawab peran modul: login, register, logout, role, middleware, Gate/@can, halaman 403. D juga membantu B di sisi backend untuk aturan validasi CRUD & pesan Bahasa Indonesia (lihat bagian 2).

#### `D-1` Tautkan tombol Edit ulasan (P0-06)
- Status: `[x] SELESAI` (sudah di main)
- Depends: -
- File: `resources/views/anime/show.blade.php`, `app/Http/Controllers/UlasanController.php`, `tests/Feature/AnimeCrudTest.php`
- Hasil: link Edit (`route('ulasan.edit', $u)`) ditambahkan di samping tombol Hapus pada daftar ulasan (`@can('kelola-ulasan', $u)`). Validasi `store()` dan `update()` di `UlasanController` disatukan lewat helper `validasiUlasan()` dengan pesan Bahasa Indonesia konsisten. Test `test_pemilik_bisa_edit_ulasan_dan_bukan_pemilik_ditolak` lulus.

#### `D-2` Test CRUD admin untuk kolom baru (P0-07)
- Status: `[x] SELESAI` (sudah di main)
- Depends: -
- File: `tests/Feature/AnimeCrudTest.php`
- Hasil: test `test_admin_bisa_simpan_dan_edit_kolom_metadata_baru` ditambahkan, memverifikasi store + update kolom `tipe`, `status_tayang`, `musim`, `studio` serta tampilannya di halaman detail anime.

#### `D-3` Reset password fungsional (P1-01)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `A-1` tidak wajib (desain form reset bisa mengikuti halaman auth existing)
- File: `app/Http/Controllers/Auth/AuthController.php`, `routes/web.php`, `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/reset-password.blade.php`, `resources/views/auth/login.blade.php`, `tests/Feature/AuthTest.php`
- Hasil: `/lupa-sandi` (`GET`/`POST`, `throttle:5,1`) dan `/reset-sandi/{token}` (`GET`/`POST`, `throttle:5,1`) diimplementasikan dengan Laravel `Password` broker (`MAIL_MAILER=log` di `.env.example`), tampilan split auth layout, serta test `Notification::fake()` + alur ganti password dan login ulang lulus.

#### `D-4` Register: throttle + validasi Terms (P1-11)
- Status: `[x] SELESAI` (sudah di main)
- Depends: -
- File: `routes/web.php`, `app/Http/Controllers/Auth/AuthController.php`, `resources/views/auth/register.blade.php`, `tests/Feature/AuthTest.php`
- Hasil: `POST /daftar` diberi `throttle:10,1`, validasi `terms => ['accepted']` dengan pesan Indonesia ditambahkan di `AuthController::register()`, `@error('terms')` ditampilkan di `register.blade.php`, serta test wajib centang terms dan 429 throttle lulus.

#### `D-5` Aturan ulasan (1 ulasan per user per anime) (P1-12)
- Status: `[x] SELESAI` (sudah di main)
- Depends: `D-1` (biar edit ulasan sudah bisa ditautkan)
- File: `app/Http/Controllers/UlasanController.php`, `resources/views/anime/show.blade.php`, `tests/Feature/AnimeCrudTest.php`
- Hasil: aturan 1 ulasan per user per anime diterapkan di `UlasanController::store()` (duplikat ditolak dengan pesan error dan diarahkan untuk edit ulasan yang ada), komentar disanitasi (`trim(strip_tags(...))`), form tulis ulasan di `show.blade.php` diganti tautan edit bila user sudah mengulas, dan test `test_satu_ulasan_per_user_per_anime_dan_sanitasi_komentar` lulus.

#### `D-6` Implementasi halaman Profil / Pengaturan akun (P1-02)
- Status: `[x] SELESAI` (`ProfilController`, `/profil` GET/PUT, `profil/edit.blade.php`, link di dropdown navbar, `ProfilTest`)
- Depends: `A-1`
- File: `app/Http/Controllers/ProfilController.php` (baru), `routes/web.php`, `resources/views/profil/`, `layouts/_navbar.blade.php`, `tests/Feature/`
- Kerjakan: halaman ubah nama, ganti password (validasi password lama + konfirmasi), link di dropdown akun navbar. Ikuti desain A-1.
- Verifikasi: `php artisan test`; ganti nama & password lalu login ulang.
- Selesai jika: halaman sesuai desain, validasi jalan, ada test.
- Est: 4 jam

#### `D-7` Implementasi catatan pribadi di modal/detail (P1-03)
- Status: `[x] SELESAI` (textarea NOTES di `_modal-tambah.blade.php`, prefill `data-catatan`, disimpan `tambahKeDaftar`, tampil di detail; desain A-2 menyusul)
- Depends: `A-2`
- File: `resources/views/anime/_modal-tambah.blade.php`, `public/js/add-to-list.js`, `app/Http/Controllers/AnimeController.php`, `resources/views/anime/show.blade.php`, `tests/Feature/`
- Kerjakan: kolom `catatan` masih ada di DB dan diterima `tambahKeDaftar`, tapi sudah hilang dari modal. Implementasikan keputusan A-2 (textarea Notes di modal yang terisi dari `data-catatan` / ditampilkan di detail). Pastikan atribut `data-*` pada tombol `[data-add-anime]` dilengkapi kalau perlu.
- Verifikasi: `php artisan test`; isi catatan di modal -> tampil di halaman detail.
- Selesai jika: catatan bisa diisi & dilihat user, ada test.
- Est: 3 jam

#### `D-8` Terapkan label bahasa di controller/flash (P1-04)
- Status: `[x] SELESAI` (flash & pesan validasi controller sudah bahasa Indonesia)
- Depends: `A-4`
- File: `app/Http/Controllers/` (pesan flash & validasi), `tests/Feature/`
- Kerjakan: sesuaikan pesan flash/pesan validasi yang terdampak keputusan label A-4. Status DB tetap Bahasa Indonesia; `UserAnime::STATUS_LABELS` tetap sumber label Inggris.
- Verifikasi: `php artisan test`.
- Selesai jika: pesan konsisten dan test lulus.
- Est: 1 jam

---

### E — Aril (H253600455) · QA, DevOps & Dokumentasi — peran modul: File & API Sendiri (P11-P12)

Tanggung jawab peran modul: fitur upload, endpoint JSON milik sendiri, API Resource, README; ditambah QA/test/CI/deploy bonus (lihat bagian 2).

#### `E-1` CI GitHub Actions (P2-08)
- Status: `[x] SELESAI commit 9b7de00` (workflow `.github/workflows/ci.yml`; run pertama di `main` @ `45a7ad0` sukses)
- Depends: -
- File: `.github/workflows/tests.yml` (baru), `README.md`
- Kerjakan: workflow pada push & PR: PHP 8.2+/8.4 (sesuai `Dockerfile`), `composer install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan test` (SQLite in-memory, `AUTO_CATALOG=false`, `ANILIST_FALLBACK=true` dari `phpunit.xml`), `vendor/bin/pint --test`. Tambah badge status di README.
- Verifikasi: push ke branch -> workflow jalan hijau.
- Selesai jika: status check muncul di PR.
- Est: 3 jam

#### `E-2` Rapikan format kode dengan Pint (P2-02)
- Status: `[x] SELESAI commit 45a7ad0` (`pint --test` 94 file PASS; hanya format, tanpa ubah logika)
- Depends: -
- File: seluruh `app/`, `routes/`, `tests/`, `config/` (yang belum rapi)
- Kerjakan: jalankan `vendor/bin/pint` (tersedia di `vendor/bin/pint`). Usahakan diff hanya format, jangan ubah logika. Kalau terlalu banyak file, pecah per folder dan pastikan test tetap lulus.
- Verifikasi: `vendor/bin/pint --test` lulus; `php artisan test`.
- Selesai jika: tidak ada diff format tersisa.
- Est: 1 jam

#### `E-3` E2E test alur kritis (P2-07)
- Status: `[x] SELESAI` (pilihan implementasi: feature test HTTP `tests/Feature/AlurKritisTest.php` karena Dusk/Playwright belum terpasang; alur: daftar -> tambah daftar -> progres sampai Selesai -> favorit -> tulis/edit/hapus ulasan -> hapus dari daftar -> keluar -> `/my-list` ditolak; plus test `/sitemap.xml` & `robots.txt`)
- Depends: -
- File: `tests/Browser/` (Laravel Dusk) atau `e2e/` (Playwright)
- Kerjakan: skenario: register -> login -> buka Catalog -> buka modal Add to List -> simpan -> buka My List -> stepper progres -> toggle favorit -> hapus dari My List -> search & filter Catalog -> buka Detail. Jalankan terhadap `php artisan serve` lokal dengan DB test khusus (jangan pakai DB kerja).
- Verifikasi: semua skenario lulus lokal.
- Selesai jika: minimal 1 test per alur dan bisa dijalankan ulang.
- Est: 6 jam

#### `E-4` Verifikasi ulang deploy Docker/Railway (P2-09)
- Status: `[x] SELESAI` (production aktif di https://anivibe.up.railway.app; auto-deploy tiap push ke `main`; volume `/var/www/html/storage/app/public`; smoke `/`, `/up`, `/api/anime`, `/anivibe` -> 200)
- Depends: `C-1`, `C-2` (kalau dump berubah)
- File: `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `README.md`
- Kerjakan: pastikan deploy bersih dari nol jalan: migrate, import dump, `storage:link`, env `AUTO_CATALOG=true`, `ANILIST_FALLBACK=true`, dan catatan bahwa upload poster di Railway butuh volume persisten / storage eksternal. Smoke test URL utama.
- Verifikasi: deploy preview/preview lokal Docker; cek beranda, catalog, detail, login.
- Selesai jika: semua halaman utama 200 dan catatan deploy di README akurat.
- Est: 3 jam

#### `E-5` Sinkronisasi dokumentasi & README (P2-10)
- Status: `[x] SELESAI commit 9b7de00` (README, ARSITEKTUR, CATATAN_TIM, RINGKASAN, RENCANA, PENJELASAN_PERAN_C sudah dicocokkan dengan kode & angka terbaru)
- Depends: -
- File: `README.md`, `docs/DESIGN.md`, `docs/ARSITEKTUR.md`, `docs/screenshots/`
- Kerjakan: update README (fitur terbaru: Figma UI, hero slider, dropdown kustom, toast, animasi, foto karakter, placeholder poster, switch `ANILIST_FALLBACK`), daftar anggota & pembagian tugas, screenshot halaman, cara menjalankan & test. Tambahkan catatan di `docs/DESIGN.md` bahwa Figma adalah sumber utama tampilan (file `1lT2usfw7uWkVzYSTkgLDo`).
- Verifikasi: baca ulang dokumen vs kode, tidak ada info basi.
- Selesai jika: README bisa dipakai orang baru untuk setup dari nol.
- Est: 3 jam

#### `E-6` Bantu QA responsive & aksesibilitas (P2-03 / P2-04)
- Status: `[x] SELESAI` (verifikasi ulang A-5: 8 selector informatif `--text-disabled` -> `--text-secondary` (`.top-rank`, `.footer-bottom`, `.result-source`, `.episode-num`, `.step-hint`, `.ml-del`, `.modal-toggle-sub`, `.auth-copyright`); target sentuh naik: `.step-btn` 24->32, `.catalog-add` 30->36, `.modal-close` 30->36, `.toast-close` 24->32, `.filter-pill` 38->40, `.nav-search` 40->44; `aria-invalid` + `aria-describedby` + `field-error` id ditambahkan di form master anime, form ulasan, dan form cepat detail; hasil cek overflow 5 ukuran: 0)
- Depends: `B-9`, `A-5`
- File: catatan temuan di dokumen ini
- Kerjakan: verifikasi ulang temuan responsive & a11y setelah dikerjakan B; jalankan cek otomatis (scrollWidth) di semua route.
- Selesai jika: laporan verifikasi ditambahkan.
- Est: 2 jam

#### `E-7` Review test & kontrak API (P1-10)
- Status: `[x] SELESAI commit 9b7de00` (`ApiTest` 12 -> 15 test: filter `tipe`/`tahun`/`status_tayang`, pagination/clamp, tanpa field sensitif, throttle 60/menit; kontrak didokumentasikan di `docs/API.md`)
- Depends: `C-6`
- File: `tests/Feature/ApiTest.php`, `README.md`
- Kerjakan: cek kontrak JSON `AnimeResource` & `UlasanResource` sesuai dokumen, cek status code & error, pastikan contoh response di README nyata.
- Selesai jika: test API lulus dan dokumentasi sesuai.
- Est: 2 jam

---

## 4. Sudah Selesai (Jangan Dikerjakan Ulang)

| Fitur | Commit | Keterangan |
|---|---|---|
| Rombak UI sesuai desain Figma AniVibe | `6164c54` | Home (hero slider, In Season, Top Anime, CTA), Catalog (filter dropdown kustom, sort, search), Detail (Characters, Episodes, Trailer, Related, Ulasan), My List, Modal Add to List, Sign In/Sign Up |
| Hero & banner detail tajam tanpa blur | `9e9c0f9` | Pakai thumbnail trailer YouTube `maxresdefault` (fallback poster tajam di kanan) |
| Dropdown katalog/sort/menu akun kustom gelap | `08dc402` | `<details class="dropdown">` + `public/js/dropdown.js` (klik luar/Escape menutup) |
| Hapus Continue with Google di login/register | `b342735` | Keputusan pemilik produk |
| Foto karakter di lingkaran avatar Characters | `21442e2` | `foto` dari Jikan/AniList; fallback inisial kalau kosong |
| Placeholder poster untuk anime tanpa gambar | `21442e2` | `.poster-fallback` gradien + huruf awal (aksesor `initial`, `placeholder_hue`); poster 4 anime seeder sudah diisi |
| Animasi halus sederhana | `cab6e0f` | Scroll reveal `[data-reveal]` + `public/js/motion.js`, stagger hero, hover lift kartu, modal/dropdown animation, `prefers-reduced-motion` dimatikan |
| Flash message jadi toast auto-hilang | `cab6e0f` | `layouts/_toast.blade.php` + `public/js/toast.js`; sukses 4 dtk, error 5 dtk, tombol tutup, pause saat hover |
| Switch `ANILIST_FALLBACK` (mode Jikan saja) | `8ddcf59` | `config/services.php`; `.env` lokal tidak menyetel (default `true`), `.env.example` & `phpunit.xml` `true` |
| Rencana kerja tim | `45d4bea` | Dokumen ini |

File/komponen penting yang sudah ada (jangan dibuat ulang):

- Layout: `resources/views/layouts/app.blade.php`, `_navbar.blade.php`, `_toast.blade.php`
- Partial kartu: `resources/views/anime/_card.blade.php`
- Halaman: `anime/home`, `index`, `show`, `mylist`, `_modal-tambah`, `_form`, `create`, `edit`; `admin/pengguna`; `ulasan/_form`, `ulasan/edit`; `auth/login`, `auth/register`; `halaman/lupa-sandi`, `privasi`, `ketentuan`; `errors/403`
- JS: `public/js/home.js`, `dropdown.js`, `motion.js`, `toast.js`, `add-to-list.js`, `my-list.js`, `detail.js`, `auth.js`, `anime-form.js`
- CSS tunggal: `public/css/app.css` (token warna/font/radius + motion token `--ease-out`, `--dur-fast/med/reveal`)
- Service: `AnimeApiService` (`cari`, `berjalan`, `halamanMusim`, `detailTambahan` cache `api.detail.v2`), `JikanService` (`halamanCepat` timeout 4 dtk), `AniListService` (`detail`, `queryMedia`)
- Model: `Anime` (fillable + aksesoris `genre_list`, `initial`, `placeholder_hue`), `UserAnime` (`STATUSES`, `STATUS_LABELS`, `labelUntuk`), `Ulasan`
- Halaman statis: `HalamanController` (`/privasi`, `/ketentuan`, `/lupa-sandi`)

---

## 5. Alur Git & Review

- Branch dari `main`: `feat/<ID>-slug` atau `fix/<ID>-slug`, contoh `feat/C-1-gabung-duplikat`, `fix/B-2-halaman-404`. Jangan commit langsung ke `main`.
- Pesan commit gaya repo: `feat: ...`, `fix: ...`, `docs: ...`, `chore: ...` (boleh diawali ID task, mis. `feat(C-1): gabung judul kembar`).
- PR wajib:
  - minimal 1 reviewer; **semua perubahan tampilan wajib approve Juli (A, UI/UX)**;
  - sertakan screenshot sebelum/sesudah untuk perubahan UI (1440px + 390px);
  - `php artisan test` lulus; `php artisan view:clear` sudah dijalankan;
  - `vendor/bin/pint` untuk file PHP yang diubah.
- Update `docs/ARSITEKTUR.md` kalau PR mengubah route, skema DB, cache, service, env, atau perilaku halaman.
- Update status task di dokumen ini dalam commit yang sama (atau commit docs terpisah).

---

## 6. Definition of Done

1. Fitur berjalan dan dicek di browser nyata (bukan hanya lolos test): 1440px, 390px, tanpa horizontal scroll.
2. `php artisan test` lulus (baseline 113 test; tambah test untuk tugas yang mengubah logika).
3. Bug di area yang disentuh ikut diperbaiki (root cause, bukan gejala).
4. Teks/format konsisten dengan keputusan bahasa (A-4) dan desain Figma.
5. Dokumentasi terkait diperbarui (`docs/ARSITEKTUR.md`, `README.md`, atau dokumen ini).

---

## 7. Catatan Teknis / Jebakan

- **Jalankan server lokal:** `php artisan serve --host=127.0.0.1 --port=8125` (Laragon lokal memakai PHP 8.1.10 sedangkan dependency butuh >= 8.2, jadi `http://anime-vibe.test` bisa 500; pakai `php` CLI yang versi 8.2+ atau `php artisan serve`).
- **Jangan pakai `composer` dari PATH di Git Bash Windows** (rusak: "Could not open input file"); pakai `php "C:/ProgramData/ComposerSetup/bin/composer.phar" <args>` -> sesuaikan path di mesin masing-masing.
- **Jikan sering timeout dari jaringan lokal** (`curl` ke `api.jikan.moe` bisa 8-21 dtk tanpa jawaban). Panggilan pelengkap detail memakai `JikanService::halamanCepat()` (timeout 4 dtk). Jangan menambah panggilan Jikan tanpa timeout pendek.
- **Test tidak pernah memanggil internet:** `phpunit.xml` memasang `AUTO_CATALOG=false`, `ANILIST_FALLBACK=true`, `CACHE_STORE=array`, `DB sqlite :memory:`. Test yang butuh API harus mem-mock `AnimeApiService` / `JikanService` / `AniListService`.
- **Gate butuh argumen model:** `@can('kelola-anime', $anime)` atau `Gate::authorize('kelola-anime', $anime)`; `@can('kelola-anime')` tanpa argumen -> error 500. Gate `kelola-ulasan` menerima model `Ulasan` (`@can('kelola-ulasan', $u)`).
- **Status DB tetap Bahasa Indonesia** (`Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`, `Dibatalkan`); label Inggris di `UserAnime::STATUS_LABELS`. Jangan ubah nilai DB.
- **Cache detail:** key `api.detail.v2.{malId}.{totalEpisode}`, 6 jam kalau berhasil, 10 menit kalau gagal total. Kalau mengubah struktur data detail (mis. tambah field karakter), naikkan versi key (v3) supaya cache lama tidak dipakai.
- **Switch API:** `ANILIST_FALLBACK` di `.env` (default `true`). `false` = Jikan saja, AniList tidak dipanggil sama sekali; pesan error jadi "Jikan sedang tidak bisa dihubungi. Coba lagi nanti.". Setelah ubah `.env` jalankan `php artisan config:clear`.
- **Dump katalog** (`database/data/anime_katalog.sql`) kebanyakan `mal_id` NULL; `ImportAnimeKatalog` melewati impor kalau ada baris `anime` dengan `mal_id` NULL (pakai `--force` untuk impor ulang).
- **Modal Add to List** bergantung pada atribut `data-*` tombol `[data-add-anime]`: `data-id`, `data-judul`, `data-tipe`, `data-tahun`, `data-episode-total`, `data-poster`, `data-status`, `data-episode`, `data-skor`, `data-favorit` (tambah `data-catatan` kalau D-7 dikerjakan). Tombol pemicu baru wajib melengkapi atribut ini.
- **Label filter Catalog** mempertahankan parameter lain lewat query string (`$urlFilter` di `anime/index.blade.php`); sort default `skor` tidak ditulis di URL. Dropdown katalog memakai `<details class="dropdown">` + link query string, bukan `<select>`.
- **Aset belum ada cache busting** (task B-5): setelah deploy user bisa melihat CSS/JS lama -> minta hard refresh dulu saat testing.
- **Toast** hanya dirender di layout normal (non-auth); halaman auth (login/register) tetap memakai alert inline untuk error.
- **Password minimal 8 karakter**; test lama memakai `secret123`.
- **Google OAuth dihapus** atas keputusan pemilik produk; jangan ditambahkan lagi.
- **`prefers-reduced-motion`** sudah dihormati di CSS global dan `motion.js`; jangan menambah animasi yang mengabaikannya.

---

## 8. Cara Update Status

Saat mengambil / menyelesaikan task, edit bagian task di dokumen ini:

- Ambil task: `- Status: \`[~] DIKERJAKAN oleh <nama/agent>, <tanggal>\``
- Selesai: `- Status: \`[x] SELESAI commit <sha>\``
- Kalau batal / tidak jadi: kembalikan ke `[ ] TODO` dengan catatan singkat alasannya.

Kalau tim memakai GitHub Issues: judul issue `[ID] Judul task` (mis. `[C-1] Gabung judul kembar`), label `P0`/`P1`/`P2` + `frontend`/`backend-data`/`backend-auth`/`qa`/`design`.

### Tabel label bahasa final (diisi oleh A-4)

Revisi keputusan A-4 (18 Des 2026): **semua teks tampilan memakai bahasa Indonesia**, istilah teknis
(user/role, genre, format TV/Movie/ONA/OVA/Special, musim Winter/Spring/Summer/Fall, episode, nama API)
tetap bahasa Inggris. Status tayang tampil sebagai Sedang Tayang / Selesai / Akan Datang.
Daftar lengkap ada di `docs/SPESIFIKASI_DESAIN_A.md` bagian A-4.

| Lokasi | Teks lama | Keputusan final |
|---|---|---|
| Navigasi | Popular / Seasonal / Upcoming / Top Airing / My List | Populer / Musim / Akan Datang / Sedang Tayang / Daftar Saya |
| Menu akun | Profile / Add Anime / Sign out | Profil / Tambah Anime / Keluar |
| Halaman detail | Synopsis / Characters / Episodes / Reviews / Related Anime | Sinopsis / Karakter / Episode / Ulasan / Anime Terkait |
| Beranda (user login) | Continue Watching / Favorites | Lanjut Menonton / Favorit |
| Status daftar | Watching / Completed / Planning / On Hold / Dropped | Sedang ditonton / Selesai / Belum ditonton / Ditunda / Dibatalkan |
| Status tayang | Airing / Finished / Upcoming | Sedang Tayang / Selesai / Akan Datang (nilai DB tidak berubah) |
| Modal Add to List | Add to My List / Save to List / Cancel / Mark as favorite | Tambah ke Daftar Saya / Simpan ke Daftar / Batal / Tandai sebagai favorit |
| Halaman auth | Welcome back / Sign in / Create account / Remember me / Forgot password? | Selamat datang kembali / Masuk / Buat akun / Ingat saya / Lupa kata sandi? |
| Label sort | Sort: Popularity / Title / Year / Newest | Urutkan: Populer / Judul / Tahun / Terbaru |
| Flash login/logout | Berhasil masuk. / Berhasil keluar. | tetap (sudah Indonesia) |
| Flash My List | Disimpan ke My List. | Disimpan ke Daftar Saya. |
| Empty state & error | - | Seluruh halaman error, empty state, `/privasi`, `/ketentuan` berbahasa Indonesia |
| Pesan validasi | - | Bahasa Indonesia di semua controller |
