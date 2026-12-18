# Screenshot Halaman AniVibe

Folder ini kosong karena screenshot lama (tampilan sebelum rombak UI Figma) sudah dihapus.
Isi dengan screenshot tampilan terbaru sebelum pengumpulan / presentasi.

## Status Isi Folder (22:00, 17 Des 2026)

Sudah ada (desktop 1440x900): `01-beranda.png`, `02-catalog.png`, `03-detail-anime.png` (anime 16878),
`05-masuk.png`, `06-daftar.png`, `11-api-anime.png`; mobile 390x844: `13-beranda-mobile.png`.

Belum ada (perlu login / setelah task selesai): `04-my-list.png`, `07-modal-tambah.png`,
`08-admin-form.png`, `09-admin-pengguna.png`, `10-ulasan-edit.png`, `12-404.png` (menunggu task `B-2`).
Isi folder saat ini: 7 PNG (6 desktop 1440x900 + 1 mobile 390x844) + README ini.

Yang perlu diambil (minimal 6 halaman utama, desktop 1440px):

| Nama file | Halaman | URL | Catatan |
|---|---|---|---|
| `01-beranda.png` | Home | `/` | hero slider + In Season + Top Anime |
| `02-catalog.png` | Catalog | `/anivibe` | filter dropdown, sort, grid kartu |
| `03-detail-anime.png` | Detail anime | `/anime/{id}` | banner, Synopsis, Characters, Episodes, Ulasan |
| `04-my-list.png` | My List | `/anime/my-list` (perlu login) | tab status, stepper progres |
| `05-masuk.png` | Login | `/masuk` | split poster + form |
| `06-daftar.png` | Register | `/daftar` | split poster + form |

Opsional / bukti fitur lain:

| Nama file | Halaman | URL | Catatan |
|---|---|---|---|
| `07-modal-tambah.png` | Modal Add to List | dari tombol + di kartu/detail (perlu login) | status pill, skor, stepper, favorit |
| `08-admin-form.png` | Form master anime | `/anime/create` (perlu login admin) | field + preview poster |
| `09-admin-pengguna.png` | Manajemen pengguna | `/admin/pengguna` (perlu login admin) | tabel pengguna |
| `10-ulasan-edit.png` | Edit ulasan | `/ulasan/{id}/edit` (perlu login pemilik) | form ulasan + foto |
| `11-api-anime.png` | JSON API | `/api/anime` | response JSON Resource |
| `12-404.png` | Halaman 404 | `/tidak-ada` | setelah task `B-2` selesai |
| `13-beranda-mobile.png` | Home mobile | `/` di 390px | bukti responsive |

Cara ambil:

1. Jalankan server: `php artisan serve --host=127.0.0.1 --port=8125`
2. Buka di browser, atur lebar 1440px (desktop) atau 390px (mobile), lalu screenshot area viewport.
3. Untuk halaman yang perlu login, pakai akun uji di `README.md` bagian 4 (akun admin/user lokal).
4. Jika Jikan timeout di mesin lokal: pakai data lokal yang sudah ada (DB berisi 14.227 anime) dan
   tunggu halaman selesai dimuat sebelum screenshot.
5. Simpan dengan nama sesuai tabel di atas (format PNG), lalu commit.

Daftar ini juga dipakai di `docs/CATATAN_TIM.md` bagian 7 dan `docs/RENCANA_KERJA_TIM.md`.
