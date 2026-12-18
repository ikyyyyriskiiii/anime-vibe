# Panduan Deploy Railway — Anime Vibe (bagian E)

Dokumen ini melengkapi `docs/CATATAN_TIM.md` bagian 5. Isinya hanya konfigurasi yang ada di repo
(`Dockerfile`, `docker/entrypoint.sh`, `railway.json`) dan langkah dashboard yang perlu dilakukan
pemilik akun Railway. **Tidak ada deploy, login, pembuatan project, atau kredensial yang dijalankan
otomatis oleh panduan ini.**

## 1. Berkas deployment di repo

| Berkas | Fungsi |
|---|---|
| `Dockerfile` | Multi-stage: `composer:2` install dependency `--no-dev`, lalu `php:8.3-apache` + ekstensi `pdo_mysql`, `mbstring`, `curl`; document root `/var/www/html/public`; Apache `mpm_prefork`; port default `8080`. |
| `docker/entrypoint.sh` | Memetakan `MYSQL*` -> `DB_*`, mewajibkan `APP_KEY`, menyesuaikan port Apache ke `$PORT`, `migrate --force` (retry 10x), `storage:link`, cache config/route/view, chown storage, lalu `exec apache2-foreground`. |
| `railway.json` | Builder `DOCKERFILE`, healthcheck `/up`, restart `ON_FAILURE` maks 3. |
| `.dockerignore` | `.env`/`.env.*`, `vendor`, `node_modules`, `tests`, `docs`, `database/data`, storage runtime tidak ikut ke image. |

Yang **tidak** dilakukan entrypoint saat startup:

- tidak ada `migrate:fresh`, `db:wipe`, atau truncate;
- tidak ada seeder demo otomatis (`SEED_DEMO` sudah dihapus dari entrypoint);
- tidak ada `anime:import-katalog` otomatis;
- tidak ada pembuatan `APP_KEY` baru (container berhenti dengan pesan jelas bila `APP_KEY` kosong).

`docker/entrypoint.sh` tetap menjalankan `php artisan migrate --force` (hanya migrasi yang belum
pernah jalan, non-destruktif) supaya instance baru dengan database kosong tetap bisa melayani request.
Risiko: bila lebih dari satu replika start bersamaan, keduanya bisa berlomba menjalankan migrasi;
pakai 1 replika saat deploy/migrasi.

## 2. Environment variables (isi di Railway Variables, bukan di repo)

Nama variabel yang perlu disetel di service web:

| Variabel | Wajib | Contoh/ketentuan |
|---|---|---|
| `APP_KEY` | Ya | Hasil `php artisan key:generate --show` di lokal. Masukkan **langsung** ke Railway Variables. Jangan ganti tiap deploy (sesi/secret terenkripsi ikut batal). Container exit bila kosong. |
| `APP_ENV` | Ya | `production`. |
| `APP_DEBUG` | Ya | `false` (jangan `true` di production). |
| `APP_URL` | Ya | URL publik domain Railway, mis. `https://<domain>.up.railway.app` (dipakai `asset()` untuk URL poster/foto & `links` API). |
| `PORT` | Otomatis | Disediakan Railway; entrypoint membaca `$PORT` (fallback `8080`). Tidak perlu diisi manual. |
| `DB_CONNECTION` | Opsional | `mysql`. Bila `DB_HOST` kosong dan `MYSQLHOST` ada, entrypoint mengisi `DB_CONNECTION=mysql` otomatis. |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Opsional | Isi eksplisit bila tidak memakai variabel service MySQL Railway. |
| `LOG_CHANNEL` | Opsional | `stack` (default). |
| `LOG_LEVEL` | Opsional | `warning` disarankan untuk production. |
| `CACHE_STORE` | Opsional | `file`. |
| `SESSION_DRIVER` | Opsional | `file`. |
| `QUEUE_CONNECTION` | Opsional | `sync`. |
| `FILESYSTEM_DISK` | Opsional | `public` (wajib untuk upload poster/foto; default repo `public` lewat `.env.example`, tetapi set eksplisit di Railway). |
| `AUTO_CATALOG` | Opsional | `true` (auto-sync Jikan/AniList + cache) atau `false` (hanya data DB). |
| `ANILIST_FALLBACK` | Opsional | `true`/`false`. |
| `JIKAN_URL`, `JIKAN_TIMEOUT`, `ANILIST_URL`, `ANILIST_TIMEOUT` | Opsional | Default di `config/services.php`; isi hanya bila perlu. |
| `ADMIN_PASSWORD`, `DEMO_PASSWORD` | Opsional | Hanya dibutuhkan saat menjalankan seeder manual (bagian 5). Jangan pakai `password` untuk admin production. |
| `SEED_DEMO` | Tidak dipakai lagi | Entrypoint tidak lagi membaca variabel ini. |

Variabel dari service MySQL Railway (otomatis tersedia bila service database di-attach):

| Variabel Railway MySQL | Dipetakan entrypoint ke |
|---|---|
| `MYSQLHOST` | `DB_HOST` |
| `MYSQLPORT` | `DB_PORT` (default `3306`) |
| `MYSQLDATABASE` | `DB_DATABASE` (default `anime_vibe`) |
| `MYSQLUSER` | `DB_USERNAME` (default `root`) |
| `MYSQLPASSWORD` | `DB_PASSWORD` |

Jangan menulis nilai secret apa pun ke README, commit, chat, atau dokumen ini. Isi langsung lewat
dashboard Railway (Variables) atau CLI milik pemilik akun.

## 3. Langkah setup dari nol (dashboard Railway)

1. Buka https://railway.com, login dengan akun GitHub pemilik project.
2. **New Project -> Deploy from GitHub repo**, pilih repo `anime-vibe`. Railway membaca
   `Dockerfile` dan `railway.json` otomatis.
3. Di service web: tab **Variables**, tambahkan semua variabel bagian 2 yang berstatus wajib
   (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`).
4. Tambahkan database: **+ New -> Database -> MySQL**. Service web otomatis menerima variabel
   `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` selama keduanya berada di
   project yang sama (atau referensikan lewat **Variables -> Add Reference**).
5. Tambahkan **Volume** di service web dengan mount path `/var/www/html/storage/app/public`.
   Tanpa volume, file upload hilang setiap redeploy (filesystem container ephemeral). Volume ini
   dipakai symlink `public/storage` yang dibuat entrypoint.
6. **Settings -> Networking -> Generate Domain** (atau pakai domain yang sudah ada), lalu salin
   domain ke variabel `APP_URL` dan redeploy bila `APP_URL` berubah.
7. Tunggu build selesai; cek **Deployments -> View Logs** untuk memastikan tidak ada pesan
   `APP_KEY belum diset` atau `Database belum siap`.

## 4. Verifikasi setelah deploy

Ganti `<domain>` dengan domain Railway:

```bash
# Healthcheck
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/up            # harapan: 200

# REST API
curl -s "https://<domain>/api/anime?per_page=1"                          # harapan: 200 JSON {data, links, meta}
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/api/anime/999999  # harapan: 404
curl -s https://<domain>/api/anime/999999                                # {"message":"Anime tidak ditemukan."}

# Halaman utama & katalog
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/anime
```

Cek manual di browser:

1. Buka `/anime`, pilih satu anime, pastikan poster tampil (URL `https://<domain>/storage/...` 200).
2. Login akun admin, buka **Tambah Anime**, unggah poster JPG/PNG/WebP <= 2 MB, simpan.
3. Buka URL poster hasil upload di tab baru (harus 200), lalu **redeploy** dan buka lagi: file harus
   tetap ada bila volume sudah terpasang.
4. Ganti poster dengan file baru, pastikan file lama terhapus dari volume.

## 5. Migrasi, seeder, dan impor katalog (manual, tidak otomatis)

| Perintah | Kapan | Risiko |
|---|---|---|
| `php artisan migrate --force` | Otomatis di entrypoint saat container start. Boleh juga dijalankan manual lewat Railway shell. | Hanya menjalankan migrasi yang belum jalan. Migrasi `2026_12_17_000020` memindahkan data lama ke `user_anime` lalu menghapus kolom/tabel lama — tidak reversibel tanpa backup. Backup database sebelum migrasi besar. |
| `php artisan migrate:status` | Audit read-only. | Tidak mengubah data. |
| `php artisan db:seed --force` | Opsional, manual, **hanya** bila ingin akun demo `admin@animevibe.test` / `user@animevibe.test` + 4 anime contoh. Butuh `ADMIN_PASSWORD`/`DEMO_PASSWORD` di Variables. | Seeder memakai `updateOrCreate`: menimpa sandi & peran kedua akun tersebut dan menambah 4 anime jika belum ada. Jangan jalankan bila akun production sudah dikelola manual. |
| `php artisan anime:import-katalog` | Opsional, manual, untuk demo offline. | Membaca `database/data/anime_katalog.sql` (~9,8 MB) yang **tidak** ikut ke image (`.dockerignore`), jadi tidak tersedia di container tanpa menyalin file dulu. Jangan jalankan tanpa disengaja karena bisa menambah ribuan baris. |
| `php artisan migrate:fresh`, `db:wipe`, `truncate` | **Jangan** di production. | Menghapus seluruh data. |

Contoh backup sebelum migrasi (dari mesin yang punya akses DB, bukan dari container):

```bash
mysqldump -h <host> -P <port> -u <user> -p <database> > backup_anime_vibe.sql
```

## 6. Troubleshooting deploy

| Gejala | Penyebab & tindakan |
|---|---|
| Container langsung berhenti, log `APP_KEY belum diset` | Isi `APP_KEY` di Railway Variables (hasil `php artisan key:generate --show`), redeploy. |
| Healthcheck `/up` gagal terus | Cek log: biasanya `Database belum siap setelah 10 percobaan`. Pastikan service MySQL ter-attach dan variabel `MYSQL*` terlihat di service web. |
| Semua URL 404 JSON | Domain tidak menunjuk ke service aktif, atau container berhenti sebelum Apache jalan (cek Deployments/Logs). |
| Halaman 500 setelah ganti `APP_URL` | Jalankan redeploy agar `config:cache` di entrypoint memuat `APP_URL` baru; pastikan `storage` & `bootstrap/cache` writable (entrypoint melakukan chown). |
| Poster/foto 404 padahal upload sukses | Volume belum terpasang di `/var/www/html/storage/app/public` atau `public/storage` symlink hilang. Symlink dibuat entrypoint (`storage:link --force`); cek volume & log. |
| Upload hilang setelah redeploy | Volume belum terpasang (lihat bagian 3 langkah 5). |
| `419 Page Expired` saat upload | Sesi/CSRF kedaluwarsa; muat ulang halaman form. Sesi disimpan di container (`SESSION_DRIVER=file`) — tetap selama container hidup; redeploy menghapus sesi. |
| `/api/anime` membalas 429 | Batas 60 permintaan/menit per IP; tunggu sesuai header `Retry-After`. |
| Aset CSS/JS lama setelah deploy | Hard refresh browser (cache busting aset belum ada di repo). |
| Foto tampil tapi URL memakai `http://` | `APP_URL` belum `https://<domain>`; perbaiki Variables lalu redeploy. |

## 7. Status deploy

Panduan ini menyiapkan repo agar **deployment-ready**. Deploy publik, pembuatan project/domain, dan
pengisian kredensial hanya dilakukan atas persetujuan eksplisit pemilik akun. Lihat
`HANDOFF_CLAUDE.md` untuk status terakhir yang terverifikasi.
