# HANDOFF — Anime Vibe, Bagian E (File & API Sendiri)

Terakhir diperbarui: 2026-12-18. Branch kerja: `feat/E-file-api-sendiri` (sudah di-rebase ke `main`).
Commit bagian E: `08d8bef` (`feat(E): upload aman, kontrak REST API, test, CI, dokumentasi, persiapan deploy Railway`).

## Status E-1 s/d E-7

| Kode | Cakupan | Status | Bukti |
|---|---|---|---|
| E-1 | Upload poster/foto | SELESAI | `app/Support/BerkasPublik.php`, `AnimeController` (create/store/update/destroy), `UlasanController`; 11 test `UploadBerkasTest` + 3 unit `BerkasPublikTest` lulus |
| E-2 | `routes/api.php` | SELESAI | 2 endpoint GET (publik read-only), `throttle:60,1`, route name `api.anime.index`/`api.anime.show`; `route:list` terverifikasi |
| E-3 | API Resource | SELESAI | `AnimeResource`, `UlasanResource` field eksplisit; daftar tidak memuat `ulasan`/field sensitif; test bocor data lulus |
| E-4 | README/docs | SELESAI | `README.md` (bagian 3.1, 6, 7, 8, 9), `docs/API.md`, `docs/DEPLOY_RAILWAY.md`, `docs/ARSITEKTUR.md`, `docs/CATATAN_TIM.md`, `docs/RINGKASAN_PERAN_TIM.md` |
| E-5 | Test | SELESAI | 102 test / 608 assertion lulus (baseline + bagian C/D yang sudah di-merge) |
| E-6 | CI | SELESAI (belum pernah jalan di GitHub) | `.github/workflows/ci.yml`: workflow `CI`, job `tests` + `lint`; YAML tervalidasi via `Symfony\Component\Yaml\Yaml::parseFile` |
| E-7 | Persiapan deploy Railway | SELESAI SEBAGAI KONFIGURASI; deploy publik TIDAK dijalankan | `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, `.dockerignore`, `docs/DEPLOY_RAILWAY.md`; `bash -n docker/entrypoint.sh` OK |

## Perubahan kode (bagian E)

- Baru:
  - `app/Support/BerkasPublik.php` — simpan/URL/path/penghapusan aman file disk `public`.
  - `tests/Feature/UploadBerkasTest.php` (11 test)
  - `tests/Unit/BerkasPublikTest.php` (3 test)
  - `.github/workflows/ci.yml`
  - `docs/API.md`, `docs/DEPLOY_RAILWAY.md`, `HANDOFF_CLAUDE.md`
- Diubah:
  - `app/Http/Controllers/AnimeController.php` — upload via helper; `Gate::authorize('kelola-anime', new Anime)` ditambahkan di `create()` & `store()` (sebelumnya user login biasa bisa POST /anime); update: simpan file baru -> update model -> hapus file lama; destroy via helper.
  - `app/Http/Controllers/UlasanController.php` — helper simpan/hapus; update menyimpan foto baru sebelum menghapus lama; validasi file kosong.
  - `app/Http/Controllers/Api/AnimeApiController.php` — index tanpa eager-load `ulasan`; `per_page` non-angka -> 20; show 404 JSON `Anime tidak ditemukan.`; `find()`.
  - `app/Http/Resources/UlasanResource.php` — `foto_hasil_url` via `BerkasPublik::url()`, `pengguna` null-safe.
  - `routes/api.php` — nama route, `whereNumber`, `throttle:60,1`.
  - `tests/Feature/ApiTest.php` — 5 -> 12 test (404 message test disesuaikan ke kontrak baru).
  - `docker/entrypoint.sh` — hapus generate `APP_KEY`, `SEED_DEMO` seed otomatis, `anime:import-katalog`; APP_KEY kosong -> exit 1.
  - `.dockerignore` — tambah `.github`, `database/data`.
  - `README.md`, `docs/ARSITEKTUR.md`, `docs/CATATAN_TIM.md`, `docs/RINGKASAN_PERAN_TIM.md`.

## Verifikasi (nyata, sudah dijalankan)

1. `php artisan test` -> `Tests: 102 passed (608 assertions)`, exit 0.
2. `php artisan test tests/Feature/ApiTest.php tests/Feature/UploadBerkasTest.php tests/Unit/BerkasPublikTest.php` -> 26 passed (191 assertions).
3. `php vendor/laravel/pint/builds/pint --test app/Http/Controllers/Api app/Http/Resources app/Support routes/api.php tests/Feature/ApiTest.php tests/Feature/UploadBerkasTest.php tests/Unit/BerkasPublikTest.php` -> `{"result":"passed"}`.
   Catatan: `pint --test` seluruh repo gagal di 25 file milik anggota lain (sudah begitu sebelum E); tidak diformat agar tidak mengubah pekerjaan mereka.
4. `php artisan route:list --json | filter api` -> `api/anime` (`api.anime.index`) dan `api/anime/{anime}` (`api.anime.show`), keduanya `ThrottleRequests:60,1`.
5. Smoke HTTP nyata (SQLite scratch di cache dir Hermes, `php artisan serve --port=8123`, env
   `AUTO_CATALOG=false FILESYSTEM_DISK=public APP_URL=http://127.0.0.1:8123`):
   - `GET /api/anime` 200 JSON `{data,links,meta}`; `GET /api/anime/1` 200 dengan ulasan;
     `GET /api/anime/999999` 404 `{"message":"Anime tidak ditemukan."}`; `?q=zzzz` 200 `data: []`;
     `?per_page=999` -> `meta.per_page=100`.
   - Login admin scratch -> `POST /anime` multipart (PNG 176 byte) 302 `/anime`; file tersimpan
     `storage/app/public/posters/U63oHTlnxCVCyyF9YCzPR4oJH2dNcFKs473iVnE4.png`; URL `/storage/...` 200
     `image/png`; `DELETE /anime/2` 302, file terhapus, URL 404.
   - Scratch DB dihapus, file upload uji sudah terhapus (`storage/app/public` kosong selain `.gitignore`).
   - DB MySQL lokal TIDAK disentuh.
6. `bash -n docker/entrypoint.sh` -> OK.
7. YAML CI diparse `Symfony\Component\Yaml\Yaml::parseFile` -> `name=CI`, trigger `push,pull_request,workflow_dispatch`, job `tests` (5 step), `lint` (4 step).
8. `curl https://anivibe.up.railway.app/`, `/up`, `/api/anime` -> 200 (18 Des 2026). URL production aktif.

## Pending / butuh persetujuan

- Deploy publik ke Railway: SUDAH AKTIF di https://anivibe.up.railway.app (auto-deploy tiap push ke `main`).
- CI GitHub Actions belum terbukti jalan (belum di-push). Push branch / buka PR hanya setelah izin;
  `git push` ke `main` memicu auto-deploy Railway.
- Verifikasi tampilan/browser upload & API di production: belum (tidak ada deployment aktif).
- `pint --test` seluruh repo masih gagal di file anggota lain (di luar bagian E).
- Project ini sebelumnya belum punya `HANDOFF_CLAUDE.md`; file ini dibuat oleh bagian E.

## Next step (satu aksi)

Commit perubahan bagian E di branch `feat/E-file-api-sendiri` (lihat perintah di bagian commit),
lalu minta izin user untuk push/PR atau deploy Railway:

```bash
"C:/Program Files/Git/cmd/git.exe" -C D:/laragon/www/anime-vibe status --porcelain
```

## Jangan disentuh (do-not-touch)

- `.env` (tidak di-commit; jangan tampilkan nilainya).
- `app/Services/JikanService.php`, `AniListService.php`, `AnimeApiService.php`, `AnimeController::simpanKatalog/katalogMusimBerjalan` (bagian C).
- `database/migrations/` (tidak ada migrasi baru untuk E).
- Form/Blade/CSS/JS milik B, auth/role/Gate/throttle login milik D, desain global milik A.
- Workflow CI tidak boleh ditambah job deploy otomatis tanpa persetujuan.
- Jangan jalankan `migrate:fresh`, `db:wipe`, `db:seed`, `anime:import-katalog` ke DB lokal/production.

## Cara demo (presentasi)

- Upload: login admin (`admin@animevibe.test`) -> `/anime/create` -> isi form + pilih `poster_file`
  (jpg/jpeg/png/webp <= 2 MB) -> Simpan -> buka URL poster `/storage/posters/<hash>...`; edit anime
  -> ganti poster -> file lama hilang dari `storage/app/public/posters`; coba file PDF / > 2 MB ->
  pesan validasi. Ulasan: login user -> halaman detail anime -> tulis ulasan + `foto_hasil` ->
  file muncul di `storage/app/public/ulasan/`.
- API: `php artisan serve` lalu `curl -s http://127.0.0.1:8000/api/anime`,
  `curl -s "http://127.0.0.1:8000/api/anime?q=frieren&genre=Adventure&per_page=5"`,
  `curl -s http://127.0.0.1:8000/api/anime/1`, `curl -s -i http://127.0.0.1:8000/api/anime/999999`.
- Test: `php artisan test` (atau 3 file E) -> 102 passed.
- CI: tampilkan `.github/workflows/ci.yml` (job `tests` + `lint`).
