# Rencana Kerja Tim — AniVibe

Dokumen ini berisi hasil audit kondisi web saat ini dan daftar pekerjaan yang masih perlu
diselesaikan, sudah dibagi per orang untuk tim 5 orang (1 UI/UX + 4 developer).

Kondisi terakhir dicek: 17 Desember 2026, commit `21442e2`
(lihat `docs/ARSITEKTUR.md` untuk peta teknis lengkap).

---

## 1. Ringkasan Kondisi Sekarang

Sudah jalan dan lulus test (`php artisan test`: 58 test, 288 assertion):

- Tampilan mengikuti desain Figma AniVibe: Home (hero slider, In Season, Top Anime, CTA),
  Catalog (filter dropdown kustom, sort, search, paginasi), Detail (banner, Synopsis,
  Characters, Episodes, Trailer, Ulasan, Related), My List, Modal Add to List, Sign In, Sign Up.
- Backend: tabel `anime` (master), `user_anime`, `ulasan`, `users`; auth + role admin
  (`role` middleware, Gate `kelola-anime`, `kelola-ulasan`); REST API `/api/anime`;
  auto-sync Jikan (fallback AniList) + cache; halaman statis `/privasi`, `/ketentuan`,
  `/lupa-sandi`.
- Data lokal: 14.240 anime, 0 tanpa poster, 7 entri My List, 2 user.

Data hasil audit (angka nyata dari database lokal):

| Pengecekan | Hasil | Artinya |
|---|---|---|
| Baris `anime` dengan `mal_id` | 76 dari 14.240 | 14.164 baris hasil dump tidak bisa ambil Characters/Episodes detail dari API |
| Baris dengan `tipe` / `status_tayang` / `musim` / `studio` | 49 | badge format, filter Type/Status/Season di Catalog masih kosong untuk sebagian besar anime |
| Baris dengan `trailer_youtube_id` | 5.403 | sisanya tidak punya tombol Watch Trailer (wajar) |
| Baris tanpa poster | 0 | aman; fallback placeholder `.poster-fallback` tetap ada untuk data baru / gambar gagal muat |
| Judul kembar | 11 judul (22 baris) | contoh: `Sousou no Frieren` id 16 (dump, `mal_id` NULL) vs id 16878 (hasil sync API); `NARUTO` id 3811 vs 16882 |
| Index tabel `anime` | hanya `id`, `mal_id` | query filter/sort 14 ribu baris masih scan tabel |
| View error | hanya `errors/403.blade.php` | 404/419/500 masih halaman bawaan Laravel |
| Test browser E2E / CI | belum ada | verifikasi masih manual + feature test PHPUnit |

---

## 2. Pembagian Peran (5 Orang)

| Kode | Peran | Fokus utama |
|---|---|---|
| **A** | UI/UX Designer (kamu) | Desain state yang belum ada di Figma, review visual tiap PR, design QA, audit aksesibilitas tampilan |
| **B** | Frontend Developer (Blade/CSS/JS) | Restyle halaman sisa (admin, ulasan, error), interaksi modal/dropdown/slider, responsive, cache busting asset |
| **C** | Backend Data & API | Dedupe data, per-kaya metadata anime, index database, cache, REST API + Resource |
| **D** | Backend Auth, Admin & Ulasan | Reset password, profil user, alur ulasan, validasi, pesan error, keamanan form |
| **E** | QA, DevOps & Dokumentasi | E2E test, CI, deploy Docker/Railway, uji instalasi bersih, update README/ARSITEKTUR, Pint |

Catatan: A tetap pegang desain; setiap PR yang mengubah tampilan wajib lewat review A dulu
sebelum merge (lihat bagian 5).

---

## 3. Daftar Pekerjaan (Backlog)

Prioritas: **P0** = wajib sebelum demo / pengumpulan, **P1** = penting untuk nilai dan
pengalaman user, **P2** = polish kalau waktu cukup. Estimasi dalam jam kerja (perkiraan).

### P0 — Wajib

| ID | Tugas | PIC | File / area terkait | Definisi selesai (acceptance) | Est. |
|---|---|---|---|---|---|
| P0-01 | Gabungkan 11 judul kembar (22 baris) dan cegah duplikat baru: `AnimeController@simpanKatalog()` sekarang mencocokkan hanya lewat `mal_id`, sehingga baris dump (`mal_id` NULL) tidak terpakai dan API bikin baris baru. Buat command `php artisan anime:gabung-duplikat` (pilih keeper yang punya `mal_id`, pindahkan `user_anime` + `ulasan`, hapus sisanya) lalu perbaiki logika upsert | C | `app/Http/Controllers/AnimeController.php`, command baru `app/Console/Commands/`, `app/Models/Anime.php` | Query cek `GROUP BY judul HAVING COUNT(*)>1` = 0 baris; `user_anime` & `ulasan` tidak hilang; ada test feature untuk command dan upsert | 4 |
| P0-02 | Command `php artisan anime:perkaya` untuk mengisi `mal_id`, `tipe`, `status_tayang`, `musim`, `studio`, `trailer_youtube_id` yang kosong lewat AniList (cari judul, batasi rate: jeda 1-2 dtk, opsi `--limit`, `--sleep`, aman dijalankan ulang/resume). Jangan timpa data yang sudah ada | C | command baru, `app/Services/AniListService.php`, `app/Models/Anime.php` | Minimal 1.000 anime teratas punya `tipe` + `studio`; badge format muncul di kartu dan filter Type/Status/Season di Catalog berisi; ada test dengan Http::fake | 6 |
| P0-03 | Pastikan halaman Detail ambil Characters + judul episode untuk anime yang tadinya tanpa `mal_id` (setelah P0-02). Verifikasi cache `api.detail.v2` dan fallback generate episode kalau API mati | C | `app/Services/AnimeApiService.php`, `AniListService.php` | Buka 5 anime hasil P0-02: muncul seksi Characters dengan foto + daftar episode berjudul; tidak error saat API gagal | 2 |
| P0-04 | Restyle halaman yang belum ikut desain baru: form master admin (`anime/create`, `anime/edit`, `_form.blade.php`), tabel `admin/pengguna`, form ulasan (`ulasan/_form.blade.php`, `ulasan/edit.blade.php`). Pakai token & komponen yang sama (`.panel`, `.field`, `.btn`) | B | `resources/views/anime/_form.blade.php`, `admin/pengguna.blade.php`, `ulasan/_form.blade.php`, `ulasan/edit.blade.php`, `public/css/app.css` | Tampilan konsisten dengan halaman lain di 1440px dan 390px, tidak ada horizontal scroll, semua test lama tetap lulus | 5 |
| P0-05 | Buat halaman error 404 (plus 419 & 500) bergaya AniVibe di `resources/views/errors/`; ambil contoh layout dari `errors/403.blade.php` | B | `resources/views/errors/` | Akses URL acak menampilkan halaman 404 berdesain, ada tombol kembali ke Home | 2 |
| P0-06 | Tautkan tombol Edit di daftar ulasan halaman detail (route `ulasan.edit` sudah ada tapi belum pernah ditautkan). Tambah test update ulasan lewat halaman edit | D | `resources/views/anime/show.blade.php`, `app/Http/Controllers/UlasanController.php`, `tests/Feature/AnimeCrudTest.php` | User pemilik ulasan melihat tombol Edit, bisa ubah rating/komentar, kembali ke detail dengan flash; test lulus | 2 |
| P0-07 | Verifikasi CRUD admin untuk kolom baru `tipe`, `status_tayang`, `musim`, `studio` (sudah diterima `AnimeController` dan tampil di `_form`): tambah test feature simpan + edit keempat kolom | D | `app/Http/Controllers/AnimeController.php`, `tests/Feature/AnimeCrudTest.php` | Test store/update dengan kolom baru lulus, nilai tampil di halaman detail | 2 |

### P1 — Penting

| ID | Tugas | PIC | File / area terkait | Definisi selesai (acceptance) | Est. |
|---|---|---|---|---|---|
| P1-01 | Reset password fungsional: aktifkan password broker Laravel, halaman `/lupa-sandi` isi email, kirim link reset (mail driver `log` / Mailtrap di `.env.example`), halaman `/reset-sandi/{token}`. Kalau tim memutuskan tetap manual, tulis alasannya di ARSITEKTUR | D | `AuthController`, `routes/web.php`, `resources/views/auth/`, `config/mail.php`, `.env.example` | Request reset membuat token, link reset bisa ganti password, login dengan password baru berhasil; test dengan `Notification::fake()` | 6 |
| P1-02 | Halaman profil / pengaturan akun: ubah nama, ganti password, tombol masuk di dropdown akun. Desain dulu di Figma oleh A, baru dikoding | A → B/D | `resources/views/profil/`, `routes/web.php`, `_navbar.blade.php` | Halaman tampil sesuai desain A, validasi jalan, ada test | 6 |
| P1-03 | Putuskan fitur `catatan` pribadi: sekarang kolomnya masih ada di DB dan diterima controller, tapi sudah tidak ada di modal Add to List. Opsi: tambah field "Notes" di modal (desain A) atau tampilkan di halaman detail saja | A → B/D | `anime/_modal-tambah.blade.php`, `public/js/add-to-list.js`, `AnimeController@tambahKeDaftar` | Tidak ada fitur setengah jadi: catatan bisa diisi/dilihat user dan ada test | 3 |
| P1-04 | Konsistensi bahasa UI. Desain memakai bahasa Inggris (Watching, Episodes, Synopsis), tapi masih ada teks Indonesia: "Ulasan", "Lanjut menonton", "Favorit", "Catatan", flash "Berhasil masuk.", dll. A tentukan daftar final; B/D terapkan; sesuaikan test yang cek teks | A → B/D | semua `resources/views/`, `tests/Feature/` | Daftar label final ditulis di dokumen ini/di Figma; tidak ada campuran bahasa yang tidak disengaja | 4 |
| P1-05 | Toast / feedback untuk aksi AJAX My List: stepper progres dan tombol favorit sekarang gagal diam-diam (`catch(function () {})` di `public/js/my-list.js`). Tambah toast "Tersimpan"/"Gagal, coba lagi" + state tombol. Desain toast oleh A | A → B | `public/js/my-list.js`, `public/css/app.css`, `layouts/app.blade.php` | Ada toast muncul setelah stepper/favorit; saat request gagal user diberi tahu; tidak mengganggu layout | 4 |
| P1-06 | Aksesibilitas modal & dropdown: focus trap di modal Add to List, kembalikan fokus ke tombol pemicu saat tutup, `aria-labelledby` sudah ada, pastikan Tab tidak keluar modal; dropdown sudah tutup dengan Escape | B | `public/js/add-to-list.js`, `public/js/dropdown.js` | Navigasi keyboard penuh: buka modal dengan Enter, Tab berputar di dalam modal, Esc menutup dan fokus kembali | 3 |
| P1-07 | Hero slider: hormati `prefers-reduced-motion` (matikan autoplay), pause saat kursor di atas hero atau tab tidak aktif (`document.hidden`), tombol indikator bisa dijangkau keyboard | B | `public/js/home.js`, `public/css/app.css` | Cek di DevTools emulasi reduced motion: slide tidak berputar otomatis; hover menghentikan rotasi | 3 |
| P1-08 | Index database: migration index untuk `anime(skor)`, `anime(tahun)`, `anime(tipe)`, `anime(status_tayang)`, `anime(musim)`, `user_anime(user_id, status)`, `ulasan(anime_id)`. Pertimbangkan FULLTEXT `judul` untuk search Catalog | C | migration baru, `AnimeController@index` | `EXPLAIN` query katalog memakai index; halaman `/anime` dan `/anime?q=...` tetap < 1 dtk di data lokal | 3 |
| P1-09 | Cache busting aset: `asset('css/app.css')` / `js/*.js` belum ada parameter versi, jadi setelah deploy user bisa dapat CSS/JS lama. Tambah helper (mis. `@assetVersi('css/app.css')` pakai `filemtime`) di `layouts/app.blade.php` dan view lain | B | `app/Providers/AppServiceProvider.php` (Blade directive) atau helper, `resources/views/layouts/app.blade.php` | URL aset jadi `app.css?v=...`; ubah file CSS lokal langsung mengubah URL | 2 |
| P1-10 | Perbarui dokumentasi & test REST API: field `tipe/status_tayang/musim/studio` sudah ada di `AnimeResource`; tambah filter `tipe`/`tahun` di `AnimeApiController` (opsional) + test + contoh response di README | C/E | `app/Http/Controllers/Api/AnimeApiController.php`, `app/Http/Resources/AnimeResource.php`, `tests/Feature/ApiTest.php`, `README.md` | Test API lulus, contoh JSON di README sesuai output nyata | 2 |
| P1-11 | Register: tambah `throttle` di `POST /daftar` (sekarang hanya login yang di-throttle), validasi checkbox Terms (sekarang hanya hiasan, tidak dicek server), samakan pesan error | D | `routes/web.php`, `AuthController@register`, `auth/register.blade.php`, `tests/Feature/AuthTest.php` | Request daftar berulang kena 429; submit tanpa centang Terms ditolak dengan pesan jelas; test | 2 |
| P1-12 | Ulasan: batasi 1 ulasan per user per anime (atau izinkan edit), sanitasi teks, paginasi daftar ulasan kalau banyak, empty state yang jelas | D | `UlasanController`, `app/Models/Ulasan.php`, `anime/show.blade.php` | Tidak bisa spam ulasan di anime yang sama; test aturan baru | 3 |

### P2 — Polish

| ID | Tugas | PIC | File / area terkait | Definisi selesai (acceptance) | Est. |
|---|---|---|---|---|---|
| P2-01 | Bersihkan CSS mati: sisa `.pill-select`, `.thumb-empty`, `.card-poster-empty`, `.auth-or`, dan rule lain yang sudah tidak dipakai di Blade; cek juga class di JS | B | `public/css/app.css` | Audit grep tiap selector: tidak ada yang 0 pemakaian | 2 |
| P2-02 | Rapikan format kode seluruh repo: `vendor/bin/pint` (dan `pint --test` di CI) | E | seluruh `app/`, `routes/`, `tests/` | `vendor/bin/pint --test` lulus tanpa diff | 1 |
| P2-03 | QA responsive menyeluruh di 360px, 390px, 768px, 1024px, 1440px untuk semua halaman (termasuk form admin & halaman baru); perbaiki overflow dan target tap | B/E | `public/css/app.css`, semua view | Tidak ada horizontal scroll; screenshot bukti tersimpan di `docs/screenshots/` | 3 |
| P2-04 | Audit aksesibilitas tampilan: kontras (`--text-disabled #4B5563` di atas `#0F0F0F` rendah untuk teks penting), `:focus-visible`, alt gambar, label form, heading berurutan. A bikin daftar temuan, B perbaiki | A → B | semua view, `public/css/app.css` | Kontras teks utama >= 4.5:1, semua input punya label, lolos cek keyboard | 4 |
| P2-05 | Meta SEO & sosial: meta description per halaman, OpenGraph/Twitter card (di detail pakai poster + skor), canonical, `sitemap.xml` & `robots.txt` | B/E | `layouts/app.blade.php`, view detail, `public/` | URL detail tampil rapi saat dibagikan (cek dengan validator OG) | 3 |
| P2-06 | Loading state: saat cache API kosong, beranda bisa menunggu 4-10 detik. Tambah skeleton / placeholder kartu atau tampilkan data lokal dulu | A → B | `anime/home.blade.php`, `AnimeController@home`, `app.css` | Beranda menampilkan sesuatu dalam < 1 dtk walau API lambat | 4 |
| P2-07 | E2E test browser (Playwright atau Laravel Dusk) untuk alur kritis: register → login → tambah ke My List → stepper progres → favorit → hapus → search & filter Catalog → buka detail | E | folder `tests/Browser/` atau `e2e/` | Semua skenario jalan di CI lokal, minimal 1 test per alur | 6 |
| P2-08 | CI GitHub Actions: jalankan `php artisan test` (SQLite in-memory, `AUTO_CATALOG=false`) + `pint --test` pada push dan PR; tambah badge di README | E | `.github/workflows/tests.yml`, `README.md` | Status check muncul di PR, merah kalau test gagal | 3 |
| P2-09 | Verifikasi ulang deploy Docker/Railway setelah semua perubahan: migrate, import dump, `storage:link`, volume poster upload, env `AUTO_CATALOG`, smoke test URL utama | E | `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `README.md` | Deploy bersih dari nol berhasil, beranda/catalog/detail/login tampil normal | 3 |
| P2-10 | Sinkronkan dokumentasi: update README (fitur terbaru, screenshot, pembagian anggota tim), tambah catatan di `docs/DESIGN.md` bahwa Figma adalah sumber utama tampilan, dan update `docs/ARSITEKTUR.md` di setiap PR yang mengubah route/skema/behavior | A/E | `README.md`, `docs/DESIGN.md`, `docs/ARSITEKTUR.md` | Dokumen tidak bertentangan dengan kode; bagian anggota & kontribusi terisi | 3 |
| P2-11 | Setelah P0-01 & P0-02: regenerasi `database/data/anime_katalog.sql` (opsional tambahkan kolom tipe/status_tayang/musim/studio), uji `migrate:fresh --seed` + `anime:import-katalog` di DB bersih, perbarui angka di test/README | C/E | `database/data/anime_katalog.sql`, `app/Console/Commands/ImportAnimeKatalog.php` | DB bersih hasil import: 0 judul duplikat, badge & filter berfungsi | 3 |

---

## 4. Beban Kerja per Orang

| Orang | Tugas P0 | Tugas P1 | Tugas P2 | Total estimasi |
|---|---|---|---|---|
| A (UI/UX) | review semua P0, desain state (P1-02, P1-03, P1-05) | koordinasi P1-03, P1-04, P1-05, P2-04 | P2-06 (desain), P2-10 | ± 15 jam |
| B (Frontend) | P0-04, P0-05 | P1-06, P1-07, P1-09, dukung P1-03/04/05 | P2-01, P2-03, P2-04, P2-05, P2-06 | ± 28 jam |
| C (Data/API) | P0-01, P0-02, P0-03 | P1-08, P1-10 | P2-11 | ± 20 jam |
| D (Auth/Ulasan) | P0-06, P0-07 | P1-01, P1-11, P1-12, dukung P1-02/03/04 | - | ± 20 jam |
| E (QA/DevOps) | bantu test P0 | P1-10 | P2-02, P2-03, P2-07, P2-08, P2-09, P2-10, P2-11 | ± 20 jam |

Urutan disarankan (2 minggu):

- Minggu 1: C kerjakan P0-01 → P0-02 → P0-03 (paling lama, mulai duluan). B kerjakan P0-04 & P0-05. D kerjakan P0-06 & P0-07. A desain state untuk P1-02/P1-03/P1-05 dan review PR yang masuk. E siapkan CI (P2-08) paralel.
- Minggu 2: selesaikan P1 (D: P1-01, P1-11, P1-12; B: P1-06, P1-07, P1-09 + implement desain A; C: P1-08, P1-10). Sisanya P2 sesuai waktu. E jalankan P2-07, P2-09, P2-11 dan rekap dokumentasi.
- H-1 demo: semua orang cek ulang halaman yang jadi tanggung jawabnya di 1440px & 390px, `php artisan test` hijau, hard refresh.

---

## 5. Alur Kerja Git & Review

- Branch dari `main`: `feat/P0-02-perkaya-metadata` atau `fix/P1-05-toast-my-list`. Jangan commit langsung ke `main`.
- Commit kecil dengan pesan jelas (gaya repo: `feat: ...`, `fix: ...`, `docs: ...`, `chore: ...`).
- Pull request wajib:
  - minimal 1 reviewer; **semua perubahan tampilan wajib di-approve A (UI/UX)** sebelum merge;
  - lampirkan screenshot sebelum/sesudah kalau mengubah UI (1440px desktop + 390px mobile);
  - `php artisan test` lulus dan `php artisan view:clear` sudah dijalankan;
  - jalankan `vendor/bin/pint` untuk file PHP yang diubah.
- Update `docs/ARSITEKTUR.md` kalau PR mengubah route, skema DB, cache, service, atau perilaku halaman.
- Jangan pakai kredensial pribadi di kode/commit; jangan commit `.env`.

### Definition of Done (semua tugas)

1. Fitur berjalan dan dicek di browser nyata (bukan hanya lolos test): 1440px, 390px, tanpa horizontal scroll.
2. `php artisan test` lulus (58 test awal + test baru untuk tugas tersebut).
3. Bug lama di area yang disentuh ikut diperbaiki (root cause, bukan gejala).
4. Teks/format konsisten dengan keputusan bahasa (P1-04) dan desain Figma.
5. Dokumentasi terkait diperbarui (`docs/ARSITEKTUR.md`, `README.md`, atau dokumen ini).

---

## 6. Catatan Teknis / Jebakan yang Perlu Diketahui Tim

- **Jikan sering timeout dari jaringan lokal** (sudah dicek, `curl` ke Jikan bisa 8-21 dtk tanpa jawaban). Semua panggilan pelengkap memakai `JikanService::halamanCepat()` (timeout 4 dtk) lalu fallback AniList. Jangan menambah panggilan Jikan tanpa timeout pendek.
- **Test tidak pernah memanggil internet**: `phpunit.xml` memasang `AUTO_CATALOG=false` dan `CACHE_STORE=array`. Test yang butuh API harus mem-mock `AnimeApiService` / `JikanService` / `AniListService`.
- **Gate `kelola-anime` butuh argumen model**: tulis `@can('kelola-anime', $anime)` atau `Gate::authorize('kelola-anime', $anime)`, bukan `@can('kelola-anime')` (akan error 500).
- **Gate ulasan**: `kelola-ulasan` menerima model `Ulasan` (`@can('kelola-ulasan', $u)`).
- **Status DB tetap Bahasa Indonesia** (`Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`, `Dibatalkan`); label Inggris ada di `UserAnime::STATUS_LABELS`. Jangan ubah nilai DB karena sudah dipakai test dan logika auto-status.
- **Cache detail**: key `api.detail.v2.{malId}.{totalEpisode}`, 6 jam kalau berhasil, 10 menit kalau gagal total. Kalau mengubah struktur data detail (mis. tambah field karakter), naikkan versi key (v3) supaya cache lama tidak dipakai.
- **Dump katalog** (`database/data/anime_katalog.sql`) baris-barisnya kebanyakan `mal_id` NULL. Command `ImportAnimeKatalog` melewati impor kalau tabel `anime` sudah berisi baris `mal_id` NULL (pakai `--force` untuk impor ulang).
- **Modal Add to List** bergantung pada atribut `data-*` pada tombol `[data-add-anime]` (`data-id`, `data-judul`, `data-tipe`, `data-tahun`, `data-episode-total`, `data-poster`, `data-status`, `data-episode`, `data-skor`, `data-favorit`). Kalau menambah tombol pemicu baru, lengkapi atribut ini.
- **Label filter Catalog** mempertahankan parameter lain lewat query string (`$urlFilter` di `anime/index.blade.php`); sort default `skor` sengaja tidak ditulis di URL.
- **Laragon lokal memakai PHP 8.1** sedangkan dependency butuh >= 8.2, jadi `http://anime-vibe.test` bisa 500. Jalankan `php artisan serve --host=127.0.0.1 --port=8125` atau ganti PHP Laragon ke 8.2+.
- **Google OAuth sudah dihapus** dari Sign In/Sign Up atas keputusan pemilik produk. Jangan ditambahkan lagi kecuali diminta.
- **Password minimal 8 karakter** (sudah diubah dari 6); test lama memakai `secret123`.

---

## 7. Cara Melaporkan Progres

Update tabel di bagian 3 dengan status di kolom ID, misalnya:

- `[ ]` belum mulai
- `[~]` sedang dikerjakan (tulis nama + tanggal di PR)
- `[x]` selesai & sudah merge

Atau pakai GitHub Issues/Projects dengan judul `P0-01 Gabung judul kembar` dan label
`P0/P1/P2` + `frontend/backend/data/qa/design`.
