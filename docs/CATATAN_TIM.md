# Catatan Tim & Operasional AniVibe

Dokumen ini menampung catatan kerja tim, kondisi lingkungan, deploy, dan troubleshooting yang
sebelumnya tercampur di `README.md`. README sengaja dibuat mengikuti permintaan modul (anggota & peran,
API & tautan dokumentasi, langkah instalasi, akun uji, daftar fitur, endpoint API).

Untuk rencana tugas per orang dan status backlog, lihat `docs/RENCANA_KERJA_TIM.md`.
Untuk peta kode & arsitektur, lihat `docs/ARSITEKTUR.md`.

---

## 1. Kondisi Terakhir (per 18 Desember 2026)

- Test: `php artisan test` -> **102 test, 608 assertion, semua lulus** (PHPUnit, SQLite
  in-memory, `CACHE_STORE=array`, `AUTO_CATALOG=false`, `ANILIST_FALLBACK=true` di `phpunit.xml`).
- Database lokal: 14.228 baris `anime` (0 tanpa poster), 7 entri `user_anime`, 2 user, 0 ulasan.
- Data katalog: 1.056 baris punya `mal_id` (> 0), 1.107 baris punya `tipe`/`status_tayang`/`musim`/`studio`
  (hasil `php artisan anime:perkaya`), 5.400 baris punya `trailer_youtube_id`, 0 judul kembar.
  13 grup duplikat (14 baris) sudah digabung lewat `php artisan anime:gabung-duplikat` (Frieren
  #1/#16 -> #16878, FMA #6174 -> #3, dll); `simpanKatalog()` kini juga mencocokkan judul/alternatif
  agar sync API tidak membuat baris kembar baru.
- Server dev: tidak ada yang berjalan permanen. Jalankan `php artisan serve --host=127.0.0.1 --port=8125`
  saat butuh mengecek tampilan.
- Detail lengkap & backlog P0/P1/P2 ada di `docs/RENCANA_KERJA_TIM.md`.

---

## 2. Kondisi API & Mode Jikan Saja

- Jaringan mesin lokal: **Jikan (`api.jikan.moe`) sering timeout** (8-21 detik tanpa jawaban);
  AniList menjawab ~0,5 detik.
- `ANILIST_FALLBACK` di `config/services.php` (default `true`): `false` = hanya Jikan, AniList tidak
  dipanggil sama sekali, pesan gagal menjadi "Jikan sedang tidak bisa dihubungi. Coba lagi nanti.".
- `.env` lokal saat ini tidak menyetel `ANILIST_FALLBACK` sehingga berlaku default `true` (AniList
  cadangan aktif; `JIKAN_TIMEOUT` default 5 dtk). `.env.example` dan `phpunit.xml` juga `true`.
- Efek bila Jikan timeout: beranda/catalog menunggu maks ~5 dtk lalu fallback AniList; bila kedua API
  gagal, kegagalan di-cache 60 dtk (`AnimeApiService::ingat`) sehingga request berikutnya langsung
  menjawab; detail ~4 dtk lalu fallback AniList / episode generik.
- Setelah mengubah `.env`, jalankan `php artisan config:clear`.
- Panggilan pelengkap detail memakai `JikanService::halamanCepat()` (satu percobaan, timeout 4 dtk).
  Jangan menambah panggilan Jikan tanpa timeout pendek.

---

## 3. Troubleshooting Lokal

- **`http://anime-vibe.test` HTTP 500 di Laragon**: Apache Laragon memakai PHP 8.1.10 sedangkan proyek
  butuh PHP >= 8.2 (Laravel 12.77.0). Pakai `php artisan serve` dari CLI PHP 8.2+, atau ubah PHP Apache
  Laragon ke 8.2+.
- **`composer` di Git Bash Windows** bisa error "Could not open input file"; pakai
  `php "C:/ProgramData/ComposerSetup/bin/composer.phar" <args>` (sesuaikan path di mesin masing-masing).
- **SSL `cURL error 60`**: isi `curl.cainfo` dan `openssl.cafile` di `php.ini` dengan path `cacert.pem`.
- **Aset CSS/JS lama** setelah deploy: belum ada cache busting (task `B-5`), minta hard refresh
  (Ctrl+Shift+R) saat mengecek perubahan tampilan.
- **Modal Add to List**: atribut `data-*` pada tombol `[data-add-anime]` wajib lengkap (`data-id`,
  `data-judul`, `data-tipe`, `data-tahun`, `data-episode-total`, `data-poster`, `data-status`,
  `data-episode`, `data-skor`, `data-favorit`).
- **Status DB tetap Bahasa Indonesia** (`Belum ditonton`, `Sedang ditonton`, `Selesai`, `Ditunda`,
  `Dibatalkan`); label Inggris di `UserAnime::STATUS_LABELS`. Jangan mengubah nilai DB.
- **Gate butuh argumen model**: `@can('kelola-anime', $anime)` / `@can('kelola-ulasan', $u)`. Tanpa
  argumen bisa error 500.
- **Cache detail**: key `api.detail.v2.{malId}.{totalEpisode}`, 6 jam bila berhasil, 10 menit bila gagal
  total. Naikkan versi key kalau struktur data detail berubah.
- **Dump katalog** (`database/data/anime_katalog.sql`): kebanyakan `mal_id` NULL; `ImportAnimeKatalog`
  melewati impor kalau sudah ada baris `anime` dengan `mal_id` NULL (pakai `--force` untuk impor ulang).

---

## 4. Akun Admin, Akun Demo & Rahasia

- Repo GitHub **public** (`https://github.com/ikyyyyriskiiii/anime-vibe`): jangan pernah commit `.env`
  lokal, sandi admin, kredensial database, token Railway, atau `APP_KEY`.
- Akun admin (`admin@animevibe.test`) dibuat seeder dari env `ADMIN_PASSWORD`. Kalau kosong, seeder memberi
  sandi acak yang tidak diketahui. Untuk laptop demo: isi `ADMIN_PASSWORD` + `DEMO_PASSWORD` di `.env` lokal
  sebelum `php artisan migrate --seed`, lalu catat sandinya di dokumen offline tim (bukan di repo).
- Akun demo (`user@animevibe.test`) memakai `DEMO_PASSWORD` (default lokal `password`).
- Seeder memakai `updateOrCreate`, jadi menjalankan `php artisan db:seed --force` ulang akan memperbarui
  akun admin/user sesuai env saat itu.
- Sandi admin production hanya disimpan di Railway Variables. Kalau bocor: ganti `ADMIN_PASSWORD` di
  Railway -> redeploy (seeder memperbarui akun admin).
- Jangan menaruh sandi production di chat/dokumen yang ikut ter-commit; bagikan ke anggota tim lewat
  jalur terpisah.

---

## 5. Deploy Online (Railway)

Aplikasi berjalan di: **https://anivibe.up.railway.app**

Panduan lengkap terbaru ada di `docs/DEPLOY_RAILWAY.md`.

Repo berisi `Dockerfile`, `docker/entrypoint.sh`, dan `railway.json` (PHP 8.3 Apache + MySQL, healthcheck
`/up`). Setiap `git push` ke branch `main` memicu build dan deploy lewat deployment trigger GitHub
repo ini. Saat container start, `entrypoint.sh` memetakan variabel `MYSQL*` ke `DB_*`, mewajibkan
`APP_KEY` dari Railway Variables (tidak lagi membuat kunci acak tiap start), menyesuaikan port Apache
ke `PORT`, menjalankan `migrate --force` (retry 10x), `storage:link --force`, lalu `config:cache`,
`route:cache`, `view:cache`. Entrypoint **tidak** lagi menjalankan seeder demo (`SEED_DEMO`) maupun
`anime:import-katalog` otomatis; keduanya manual bila diperlukan (risiko di `docs/DEPLOY_RAILWAY.md`).

Langkah setup dari nol:

1. Buka https://railway.com -> login dengan GitHub -> **New Project -> Deploy from GitHub repo** -> pilih
   repo ini.
2. Di service web: **Variables** -> `APP_KEY` (wajib; isi dengan hasil `php artisan key:generate --show`
   dari lokal — container berhenti bila kosong), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`,
   `FILESYSTEM_DISK=public`, `LOG_LEVEL=warning`. Opsional: `ADMIN_PASSWORD` dan `DEMO_PASSWORD` hanya
   bila ingin menjalankan seeder manual (`php artisan db:seed --force`) untuk akun uji
   `admin@animevibe.test` / `user@animevibe.test`. Jangan pakai `password` untuk admin di production.
3. **+ New -> Database -> MySQL**. Service web otomatis membaca variabel `MYSQLHOST`, `MYSQLPORT`,
   `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` dari service MySQL (atau tambahkan sebagai Variables
   reference).
4. **Settings -> Networking -> Generate Domain** -> buka URL publiknya; samakan dengan `APP_URL`.
5. Tambahkan volume di service web dengan mount path `/var/www/html/storage/app/public` agar upload poster
   dan foto ulasan tidak hilang saat redeploy.

Deploy manual bila perlu: `railway redeploy --from-source -s web -y` (atau cukup push ke `main`).

Catatan: `Dockerfile` dan `docker/entrypoint.sh` menormalkan Apache ke `mpm_prefork` (menonaktifkan
`mpm_event`/`mpm_worker`) agar container tetap bisa start saat volume terpasang. Tanpa volume, file upload
(`storage/app/public`) disimpan di disk container dan hilang setiap redeploy. Verifikasi ulang deploy
setelah perubahan besar masih menjadi tugas tim (lihat `E-4` di `docs/RENCANA_KERJA_TIM.md`).

---

## 6. Alur Git & Berbagi Akses ke Anggota Tim

- Repo GitHub **public** — siapa pun yang punya link bisa melihat kode tanpa akun GitHub
  (`https://github.com/ikyyyyriskiiii/anime-vibe` -> **Code -> Download ZIP**, atau
  `git clone https://github.com/ikyyyyriskiiii/anime-vibe.git`). Karena public, **jangan menaruh sandi admin
  atau rahasia apa pun di repo**.
- Branch dari `main`: `feat/<ID>-slug` atau `fix/<ID>-slug` (contoh `feat/C-1-gabung-duplikat`). Jangan
  commit langsung ke `main` karena push ke `main` otomatis deploy ke Railway.
- PR wajib minimal 1 reviewer; perubahan tampilan wajib approve Juli (UI/UX); `php artisan test` lulus;
  update `docs/ARSITEKTUR.md` bila mengubah route/skema/service/env/cache; update status task di
  `docs/RENCANA_KERJA_TIM.md`. Detail ada di bagian 5 dokumen itu.
- Minta teman membuat akun GitHub gratis (`https://github.com/signup`).
- Undang jadi collaborator: buka `https://github.com/ikyyyyriskiiii/anime-vibe/settings/access` ->
  **Add people** -> masukkan **username GitHub** teman -> pilih izin **Write** (bisa push) atau **Read**
  (hanya baca) -> kirim undangan. Teman login lalu menekan **Accept invitation** di email/notifikasi GitHub.
- Clone & jalankan lokal:

```bash
git clone https://github.com/ikyyyyriskiiii/anime-vibe.git
cd anime-vibe
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env, isi ADMIN_PASSWORD/DEMO_PASSWORD, lalu:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- Untuk push dari branch sendiri:

```bash
git checkout -b fitur-nama-teman
# edit kode
git add .
git commit -m "fitur: ..."
git push origin fitur-nama-teman
```

- Penolakan akses (403/404) saat clone / Download ZIP berarti undangan belum diterima atau akun GitHub
  belum terdaftar sebagai collaborator.
- Karena repo sudah public, clone / Download ZIP tidak butuh undangan. Undangan **Write** hanya perlu bila
  teman ingin ikut push ke repo (dan `main` otomatis deploy ke Railway, jadi pakai branch + PR). Untuk
  sekadar baca kode cukup Download ZIP; tidak perlu git maupun push.
- Akses dashboard Railway: buka `https://railway.com` -> login akun pemilik project -> pilih
  workspace/project `anime-vibe` -> **Settings -> Members** (atau **Invite** di workspace) -> undang email
  Railway teman, pilih role **Member**. Jangan bagikan token Railway, `APP_KEY`, kredensial MySQL, atau
  `.env`.

---

## 7. Screenshot, Laporan & Dump Katalog

- `docs/screenshots/` berisi 7 PNG tampilan terbaru: 6 desktop 1440x900 (`01-beranda`, `02-catalog`,
  `03-detail-anime`, `05-masuk`, `06-daftar`, `11-api-anime`) + 1 mobile 390x844 (`13-beranda-mobile`).
  Belum diambil (perlu login / menunggu `B-2`): `04-my-list`, `07-modal-tambah`, `08-admin-form`,
  `09-admin-pengguna`, `10-ulasan-edit`, `12-404` — rincian di `docs/screenshots/README.md`.
- `docs/laporan.pdf` / `docs/laporan.html` juga dokumen laporan lama; sesuaikan bila dipakai untuk
  pengumpulan.
- `docs/erd.png` / `docs/erd.svg`: cek ulang relasi terbaru sebelum dikumpulkan (tabel: `users`, `anime`,
  `user_anime`, `ulasan`; `rak` sudah dihapus).
- Dump katalog: `database/data/anime_katalog.sql` (~10,9 MB, 14.224 baris di dump, 14.228 di database
  setelah sinkronisasi; sudah termasuk kolom `tipe,status_tayang,musim,studio`). Dihasilkan ulang di
  `C-7` (18 Des 2026) dan diuji di database bersih: 14.228 anime, 0 judul kembar.

---

## 8. Aturan untuk Agent / Developer Berikutnya

- Jangan commit `.env`, kredensial, atau data pribadi user.
- Jangan mengubah nilai status DB; jangan menambah Google OAuth; jangan menghapus/melemahkan test yang ada.
- Jangan mengubah tampilan tanpa review Juli (A, UI/UX); lampirkan screenshot sebelum-sesudah (1440px & 390px).
- Jangan jalankan perintah destruktif ke database produksi (`migrate:fresh`, `db:wipe`); untuk eksperimen
  pakai database terpisah.
- Test tidak boleh memanggil internet: `phpunit.xml` memasang `AUTO_CATALOG=false`, `ANILIST_FALLBACK=true`,
  `CACHE_STORE=array`, `DB sqlite :memory:`. Mock `AnimeApiService` / `JikanService` / `AniListService`.
- Detail jebakan teknis lain & backlog: `docs/RENCANA_KERJA_TIM.md` bagian 7 dan `docs/ARSITEKTUR.md`.
