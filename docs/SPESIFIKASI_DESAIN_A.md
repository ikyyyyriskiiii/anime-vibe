# Spesifikasi Desain — Task A-1 s/d A-6

Disusun untuk melengkapi `docs/RENCANA_KERJA_TIM.md` bagian 3 (peran A, Juli).
Acuan token: `docs/DESIGN.md` + `docs/design-tokens.json` (file Figma `1lT2usfw7uWkVzYSTkgLDo`,
layar 1440px yang sudah ada: Home, Catalog, Detail, My List, Modal Add to List, Sign In, Sign Up).
Tanggal: 18 Desember 2026.

Karena frame Figma baru belum digambar, setiap bagian di bawah ini berfungsi sebagai **spec siap pakai**
untuk developer (B/D): ukuran, token, state, dan teks final. Kalau nanti frame Figma dibuat, angka di sini
yang dipakai sebagai default.

---

## A-1 — Halaman Profil / Pengaturan akun (P1-02)

URL: `/profil` (login wajib). Implementasi kode: `D-6` (`ProfilController`, `resources/views/profil/edit.blade.php`).

### Tata letak desktop 1440px
- Konten: `.container.page-narrow` (max-width 868px, padding bawah 40px) di tengah, latar `background #0F0F0F`.
- Header halaman: eyebrow badge `AKUN` (komponen `eyebrow-badge`: latar `primarySoft #201633`, teks
  `primaryText #A78BFA`, radius `full`, `label-caps` 12px/1.2px) di atas judul.
- Judul: `display-h2` Bebas Neue 44px kapital, teks `textPrimary #F9F9F9`.
- Subjudul: `body-small` 13px, `textSecondary #9CA3AF`: "Ubah nama tampilan dan kata sandi akun AniVibe kamu."
- Form dalam satu panel `surface #1A1A1A` radius 16px (`rounded.2xl`), padding 24px, tanpa border dan tanpa
  shadow (aturan DESIGN.md: kedalaman lewat warna permukaan).

### Susunan field (satu kolom, jarak antar field 16px)
| # | Field | Komponen | Atribut |
|---|---|---|---|
| 1 | Nama | `input` tinggi 48px, radius 8px, latar `input #1F1F1F`, label caps 12px di atas | `name`, `maxlength=100`, `required`, `autocomplete="name"` |
| 2 | Email | `input` state disabled: latar `surfaceAlt #242424`, teks `textSecondary`, tidak bisa diubah | `type="email"`, `disabled` |
| 3 | Kata sandi lama | `input type=password` | `autocomplete="current-password"`, placeholder "Isi hanya jika ingin mengganti kata sandi" |
| 4 | Kata sandi baru | `input type=password` | `autocomplete="new-password"`, placeholder "Minimal 8 karakter" |
| 5 | Ulangi kata sandi baru | `input type=password` | `autocomplete="new-password"` |

Pemisah visual antar kelompok (data akun vs ganti sandi): `divider` 1px `border #2D2D2D` dengan jarak 24px,
judul kelompok `label-caps` 12px `textSecondary` ("DATA AKUN", "GANTI KATA SANDI").

### Aksi
- Tombol primer tunggal: "Simpan" (`button-primary`: latar `primary #7C3AED`, teks `#F9F9F9`, tinggi 44px,
  radius 8px, `label-semibold` 15px, hover `primaryHover #6D28D9`).
- Tombol sekunder: "Batal" (`button-secondary`: latar `surfaceAlt #242424`) → kembali ke Home.
- Satu layar hanya satu tombol primer (aturan DESIGN.md).

### State
| State | Tampilan |
|---|---|
| Default | Field berisi data sekarang (`old('name', $user->name)`), tidak ada alert |
| Error validasi | Panel `alert alert-error` di atas form berisi daftar pesan; field bermasalah diberi `aria-invalid="true"` + `field-error` 12px di bawah field |
| Sukses | Toast kanan atas `toast-sukses` "Profil diperbarui." (auto-dismiss 4000 ms) — mekanisme `layouts/_toast` |
| Proses simpan | Tombol "Simpan" `disabled` + teks "Menyimpan..." (opsional, JS) |

### Mobile 390px
- `.container.page-narrow` padding-inline 24px → konten full width.
- Semua field dan tombol full width; tombol "Simpan" di atas "Batal".
- Tinggi target sentuh minimal 44px.

### Token yang dipakai
`background #0F0F0F`, `surface #1A1A1A`, `surfaceAlt #242424`, `input #1F1F1F`, `border #2D2D2D`,
`textPrimary #F9F9F9`, `textSecondary #9CA3AF`, `primary #7C3AED`, `primaryHover #6D28D9`,
`primaryText #A78BFA`, `primarySoft #201633`, radius 8/12/16px, font Bebas Neue (judul) + Plus Jakarta Sans (isinya).

---

## A-2 — Field Notes di modal Add to List (P1-03)

### Keputusan
Catatan pribadi **masuk ke modal Add to List** sebagai textarea `NOTES` (bukan hanya di detail).
Alasan: kolom `user_anime.catatan` sudah ada di database dan diterima `tambahKeDaftar`, jadi user bisa mengisi
catatan saat menandai anime tanpa pindah halaman.

### Spec komponen
- Posisi: setelah baris toggle `FAVORITE`, sebelum baris tombol `Cancel` / `Save to List`.
- Label: `label-caps` 12px uppercase `textSecondary`, teks "NOTES".
- Kontrol: `<textarea>` tinggi 2 baris (`rows="2"`), latar `input #1F1F1F`, border 1px `border #2D2D2D`,
  radius 8px, teks `body-small` 13px `textPrimary`, padding 14px, placeholder
  "Catatan pribadi (opsional)" warna `textSecondary`.
- Maksimum 500 karakter (`maxlength="500"`), resize vertikal.
- Saat modal dibuka untuk edit: textarea terisi dari atribut `data-catatan` tombol pemicu.
- Saat disimpan kosong: nilai disimpan `null` (bukan string kosong).
- Tampilan setelah tersimpan: section "Catatan" di halaman detail (`note-panel`), judul seksi `display-h3` 30px.
- State error: tidak ada validasi khusus selain `nullable|string`; batas 500 karakter dijaga atribut HTML.

---

## A-3 — Review toast & mini-interaction My List (P1-05)

### Review komponen toast yang ada (`layouts/_toast.blade.php` + `.toast*` di `public/css/app.css`)
- Latar `surface #1A1A1A`, border 1px `border #2D2D2D`, radius 10px (`rounded.lg`), teks 13px `textPrimary`.
- Ikon bulat 20px: sukses `rgba(34,197,94,0.16)` + ikon `#4ade80`; error `rgba(248,113,113,0.16)` + `--danger`.
- Posisi: fixed kanan atas, top 88px (di bawah navbar 72px), kanan 24px, lebar `min(380px, 100vw - 32px)`;
  mobile ≤600px: top 76px, kiri/kanan 16px.
- Animasi masuk `toastIn` 0.28s, keluar `toastOut` 0.22s; auto-dismiss 4000ms (sukses) / 5000ms (error);
  hover menahan timer (lanjut 1500ms setelah kursor keluar).
- **Verdict: cocok dengan bahasa desain, tidak perlu restyle.** Pakai komponen ini, jangan bikin style baru.

### Spec toast untuk aksi AJAX My List (dipakai `B-6`)
| Aksi | Tipe | Teks | Durasi | ARIA |
|---|---|---|---|---|
| Stepper progres berhasil | sukses | `Progress tersimpan` | 4000 ms | `role="status"`, `aria-live="polite"` |
| Stepper progres gagal | error | `Gagal menyimpan, coba lagi` | 5000 ms | `role="alert"` |
| Favorit aktif | sukses | `Ditambahkan ke favorit` | 4000 ms | `role="status"` |
| Favorit nonaktif | sukses | `Dihapus dari favorit` | 4000 ms | `role="status"` |
| Favorit gagal | error | `Gagal menyimpan, coba lagi` | 5000 ms | `role="alert"` |

### Mini-interaction My List
- Stepper `+`/`−`: nilai dan isi progress bar berubah optimis di layar, request dikirim setelah 250 ms
  (debounce) — kalau gagal, angka dikembalikan dan toast error muncul.
- Tombol favorit (ikon hati): toggle `is-fav` + `aria-pressed` true/false, lalu toast sukses.
- Tidak ada spinner tambahan; toast cukup sebagai penanda eksplisit hasil aksi.

---

## A-4 — Daftar label bahasa UI final (P1-04)

### Keputusan
**Bahasa Inggris untuk semua teks tampilan** (judul, tombol, label, empty state, flash/toast, pesan validasi),
mengikuti layar Figma dan `docs/DESIGN.md` (label caps & tombol sudah Inggris). Bahasa Indonesia hanya tersisa
di dokumen internal (README/docs) dan komentar kode. Status di database tidak diubah (nilai `Sedang ditonton`
dst. tetap seperti di DB; yang diterjemahkan hanya label tampilan lewat `UserAnime::STATUS_LABELS`).

### Peta label (dipakai `B-7` dan `D-8`)
| Lokasi | Sekarang | Final |
|---|---|---|
| Detail — judul seksi ulasan | Ulasan (n) | Reviews (n) |
| Detail — label form ulasan | Ulasan | Review |
| Detail — placeholder komentar | Tulis pendapatmu... | Write your review... |
| Detail — tombol kirim ulasan | Kirim | Post review |
| Detail — link edit ulasan | Edit ulasanmu / Edit ulasan | Edit your review |
| Detail — empty ulasan | Belum ada ulasan. Jadilah yang pertama menulis ulasan. | No reviews yet. Be the first to write one. |
| Detail — fallback nama penulis | Pengguna | User |
| Detail — judul seksi catatan | Catatan | Notes |
| Detail — tombol hapus anime | Hapus | Delete |
| Detail — tombol daftar/ubah | Add to My List / Edit in My List | (tetap, sudah Inggris) |
| Detail — konfirmasi hapus | Hapus anime ini dari database? / Hapus ulasan ini? | Delete this anime from the database? / Delete this review? |
| Beranda — panel user | Lanjut menonton | Continue Watching |
| Beranda — panel user | Favorit | Favorites |
| Beranda — empty panel | Belum ada yang sedang ditonton. / Belum ada favorit. | Nothing in progress yet. / No favorites yet. |
| Beranda — hero kosong | Belum ada data anime musim berjalan. Coba buka Catalog atau muat ulang nanti. | No seasonal anime data yet. Try the Catalog or refresh later. |
| Modal Add to List | Catatan pribadi (opsional) | Personal note (optional) |
| Modal Add to List — label | NOTES | NOTES (tetap) |
| My List — empty state | My List masih kosong | Your My List is empty |
| My List — sub empty state | Tambahkan anime dari Catalog untuk mulai melacak progresmu. | Add anime from the Catalog to start tracking your progress. |
| My List — aria search | Cari di My List | Search my list |
| Katalog — empty state | Tidak ada anime ditemukan / Coba kata kunci lain atau reset filter. / Lihat semua anime | No anime found / Try another keyword or reset the filters. / Browse all anime |
| Katalog — aria search | Cari anime di katalog | Search anime in catalog |
| Katalog — sumber data | Updated from Jikan | (tetap) |
| Navbar — aria search | Cari anime | Search anime |
| Navbar — menu akun | My List / Profil / Add Anime / Pengguna / Sign out | My List / Profile / Add Anime / Users / Sign out |
| Profil — judul & subjudul | Profil / Ubah nama tampilan dan kata sandi akun AniVibe kamu. | Profile / Update your display name and password. |
| Profil — field | Nama / Kata sandi lama / Kata sandi baru / Ulangi kata sandi baru | Name / Current password / New password / Confirm new password |
| Profil — tombol | Simpan / Batal | Save / Cancel |
| Profil — eyebrow | Akun | ACCOUNT |
| Profil — placeholder | Isi hanya jika ingin mengganti kata sandi / Minimal 8 karakter | Leave blank to keep your current password / Minimum 8 characters |
| Form master anime | Tambah Anime / Edit Anime / Tambah data master anime baru ke katalog. / Simpan / Simpan Perubahan / Batal / Cari | Add Anime / Edit Anime / Add a new anime master record to the catalog. / Save / Save Changes / Cancel / Search |
| Form master anime — label | Cari dari Jikan / MyAnimeList (cadangan AniList, isi otomatis) | Search from Jikan / MyAnimeList (AniList fallback, auto-fill) |
| Form ulasan | Rating (1 - 10) / Tanggal tonton / Komentar / Foto hasil tonton (jpg/png/webp, maks 2 MB) / Batal / Perbarui | Rating (1 - 10) / Watch date / Comment / Watch photo (jpg/png/webp, max 2 MB) / Cancel / Update |
| Halaman edit ulasan | Edit ulasan / Kembali ke detail anime / Ulasan / Perbarui | Edit review / Back to anime detail / REVIEW / Update |
| Admin pengguna | Kelola pengguna / Halaman khusus admin. / Nama / Email / Role / My List / Ulasan / Aksi / Hapus / Akun Anda / Hapus pengguna ini? | Manage users / Admin only page. / Name / Email / Role / My List / Reviews / Actions / Delete / You / Delete this user? |
| Auth — lupa sandi | Lupa Kata Sandi / Masukkan email akunmu untuk menerima tautan reset kata sandi. | Forgot Password / Enter your account email to receive a reset link. |
| Auth — reset sandi | Reset Kata Sandi / Buat kata sandi baru untuk akun AniVibe kamu. / Simpan Kata Sandi | Reset Password / Create a new password for your AniVibe account. / Save Password |
| Halaman statis | judul & isi campur Indonesia/Inggris | Terjemahkan isi `/privasi` dan `/ketentuan` ke Inggris; judul sudah Inggris (Privacy Policy, Terms of Use) |
| Flash — login/logout | Berhasil masuk. / Berhasil keluar. | Signed in. / Signed out. |
| Flash — register | Akun berhasil dibuat. Selamat datang! | Account created. Welcome! |
| Flash — login gagal | Email atau kata sandi salah. | Wrong email or password. |
| Flash — reset sandi | Kata sandi berhasil diperbarui. Silakan masuk. | Password updated. Please sign in. |
| Flash — lupa sandi (email tak ada) | Kami tidak dapat menemukan pengguna dengan alamat email tersebut. | We can't find a user with that email address. |
| Flash — token reset | Token reset kata sandi tidak valid atau sudah kedaluwarsa. | This password reset token is invalid or has expired. |
| Flash — My List | Disimpan ke My List. / Anime dihapus dari My List. | Saved to My List. / Removed from My List. |
| Flash — ulasan | Ulasan berhasil disimpan/diperbarui/dihapus. | Review saved/updated/deleted. |
| Flash — ulasan ganda | Anda sudah menulis ulasan untuk anime ini. Silakan edit ulasan yang ada. | You have already reviewed this anime. Edit your existing review. |
| Flash — master anime | Anime berhasil ditambahkan/diperbarui/dihapus. | Anime added/updated/deleted. |
| Flash — admin | Pengguna berhasil dihapus. / Tidak dapat menghapus akun sendiri. | User deleted. / You can't delete your own account. |
| Flash — profil | Profil diperbarui. | Profile updated. |
| Pesan validasi (semua controller) | Nama wajib diisi. / Kata sandi minimal 8 karakter. / dst. | Required. / Password must be at least 8 characters. / dst. (pola sama, terjemahkan seluruh pesan di `AuthController`, `AnimeController`, `UlasanController`, `ProfilController`) |
| Download gambar/sampul | (tidak ada) | (tidak ada) |

Catatan untuk B-7/D-8: jangan ubah nilai status DB (`Sedang ditonton`, `Selesai`, dst.), hanya teks tampilan.
`resources/views/halaman/lupa-sandi.blade.php` tampaknya view lama yang tidak dipakai route (`/lupa-sandi`
memakai `auth/forgot-password.blade.php`); boleh dihapus saat B-7 mengecek.

---

## A-5 — Audit aksesibilitas tampilan (P2-04)

Hasil audit kode (bukan uji screen reader). Ukuran kontras dihitung dengan rumus WCAG 2.x.

### 1. Kontras warna token (latar gelap)
| Pasangan | Rasio | Status |
|---|---|---|
| `textPrimary #F9F9F9` di `background #0F0F0F` | 18.21:1 | Lolos AAA |
| `textPrimary` di `surface #1A1A1A` | 16.53:1 | Lolos AAA |
| `textSecondary #9CA3AF` di `background` / `surface` / `surfaceAlt` | 7.55 / 6.86 / 6.11:1 | Lolos AA |
| `primaryText #A78BFA` di `background` | 7.04:1 | Lolos AAA |
| `primaryText` di `primarySoft #201633` | 6.30:1 | Lolos AA |
| `#F9F9F9` di `primary #7C3AED` | 5.41:1 | Lolos AA |
| `#F9F9F9` di `primaryHover #6D28D9` | 6.75:1 | Lolos AA |
| `star #FBBF24` di `background` / `surface` | 11.48 / 10.43:1 | Lolos AAA |
| `statusAiring #22C55E` di `surface` | 7.64:1 | Lolos AAA |
| `statusUpcoming #3B82F6` di `surface` | 4.73:1 | Lolos AA |
| **`textDisabled #4B5563` di `background`** | **2.54:1** | **GAGAL AA (butuh 4.5:1)** |
| **`textDisabled` di `surface`** | **2.30:1** | **GAGAL AA** |
| **`textDisabled` di `surfaceAlt`** | **2.05:1** | **GAGAL AA** |

Temuan kontras (untuk B):
- `--text-disabled` dipakai di 12 selector: `.dot-sep`, `.top-rank` (nomor ranking Top Anime), `.footer-bottom`,
  `.breadcrumb span[aria-hidden]`, `.result-source`, `.page-ellipsis`, `.episode-num` (nomor episode di Detail),
  `.step-hint`, `.ml-del`, `.modal-toggle-sub`, `.input-wrap input::placeholder`, `.auth-copyright`.
- Rekomendasi: teks yang informatif (nomor ranking, nomor episode, `.result-source`, `.step-hint`,
  `.modal-toggle-sub`, placeholder, copyright) ganti ke `--text-secondary #9CA3AF` (6.1-7.5:1).
  `--text-disabled` hanya untuk elemen dekoratif (`aria-hidden`, pemisah `·`) — misalnya `.dot-sep`,
  `.page-ellipsis`, `.breadcrumb span[aria-hidden]` boleh tetap.
- Placeholder input: tetap harus terbaca; pakai `textSecondary`.

### 2. Ukuran target sentuh
| Elemen | Ukuran sekarang | Catatan |
|---|---|---|
| `.btn` | 44px | OK |
| `.step-btn` (stepper My List) | 24x24px | Lolos minimum WCAG 2.2 AA (24px), tapi kecil untuk jempol; rekomendasi 44px di mobile |
| `.step-lg` (modal) | 44x44px | OK |
| `.catalog-add` (tombol + di kartu) | 30x30px | Lolos AA minimum; rekomendasi 40-44px atau area klik diperluas |
| `.modal-close` | 30x30px | Rekomendasi 44px |
| `.toast-close` | 24x24px | Di batas minimum; rekomendasi 32-44px |
| `.filter-pill` | tinggi 38px | Rekomendasi 44px di mobile |
| `.nav-search input` | tinggi 40px | Di bawah 44px; rekomendasi 44px di mobile |

### 3. Heading & struktur
- Semua halaman utama punya tepat satu `<h1>` (Home: hanya satu yang dirender karena hero fallback di `@else`;
  Catalog, Detail, My List, Profil, Admin, Ulasan edit, Auth, Error: satu `<h1>`).
- Detail: seksi memakai `<h2>` (Synopsis, Characters, Episodes, Trailer, Notes, Reviews) — urutan tidak melompat.
- Home: `h2` (In Season, Top Anime, My List, CTA) lalu `h3` (Continue Watching, Favorites) — tidak melompat.
- Tidak ada temuan yang perlu diperbaiki.

### 4. Form & label
- Semua `<input>`, `<select>`, `<textarea>` punya nama aksesibel: dibungkus `<label class="auth-field">` /
  `<label class="field">`, atau punya `aria-label` (search, stepper, radio status di `label.opt-pill`).
  Pengecekan `grep` tidak menemukan kontrol tanpa label.
- `aria-invalid="true"` sudah ada di input auth saat `@error`; belum ada di form master anime, form ulasan,
  dan profil → tambahkan `@error('x') aria-invalid="true" @enderror` dan hubungkan `field-error` dengan
  `aria-describedby` saat B-7/D-8 mengerjakan form.
- Pesan error validasi tampil dekat field (`field-error` 12px) dan dalam panel `alert-error` di atas form.

### 5. Gambar & ikon
- Semua `<img>` punya `alt` (poster `alt="Poster {judul}"`, foto ulasan `alt="Foto ulasan"`, preview modal
  `alt="Poster {judul}"`); fallback poster berupa huruf awal memakai `aria-hidden="true"` — benar karena tidak
  membawa informasi baru.
- Semua tombol ikon punya `aria-label` (tutup modal, tutup toast, `+`/`−` stepper, toggle kata sandi,
  tombol tambah di kartu katalog).

### 6. Fokus & gerakan
- Global `:focus-visible` ada di `app.css` baris 98; `opt-pill` dan checkbox kustom punya gaya fokus sendiri.
- `prefers-reduced-motion`: CSS punya blok `no-preference` dan `reduce`; JS hero (`home.js`) tidak menjalankan
  autoplay saat reduced-motion (selesai di B-4).
- Modal Add to List: `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, Escape, focus trap dan
  pengembalian fokus sudah ada (B-3).
- Perlu dicek manual di browser (belum bisa diverifikasi dari kode): urutan Tab di navbar (`details.user-menu`
  dan dropdown filter) dan tampilan ring fokus pada `summary`.
- Live region: `.toast-stack` memakai `aria-live="polite"` + `aria-atomic="true"`; toast error `role="alert"`.

---

## A-6 — Desain loading state beranda (P2-06)

Konteks: `home()` memanggil `AnimeApiService::berjalan()` (Jikan timeout 5 detik lalu fallback AniList) sebelum
merender. Pada kunjungan pertama tanpa cache, layar bisa kosong 4-10 detik.

### Spec skeleton (untuk `B-11`)
- Tampilkan kerangka halaman segera (tanpa menunggu API), lalu isi data setelah tersedia (AJAX/partial atau
  render data lokal dulu). Tidak ada spinner; hanya blok skeleton.
- Bentuk skeleton mengikuti ukuran konten akhir agar tidak ada layout shift:
  1. **Hero**: blok penuh lebar konten, tinggi 420px (desktop) / 320px (mobile), radius 16px.
     Di dalamnya: bar judul (Bebas Neue 112px → skeleton tinggi 64px, lebar 60%), bar meta (tinggi 16px, lebar 30%),
     dua bar tombol (tinggi 44px, lebar 140px).
  2. **In Season** (`h2` tampil normal, teks asli): grid 6 kolom kartu; tiap kartu blok poster
     193x270px (rasio 193/270) radius 10px + bar judul tinggi 16px lebar 85% + bar meta tinggi 12px lebar 45%.
  3. **Top Anime**: 8 baris kartu horizontal (poster 54x76px radius 10px + bar judul 16px).
- Komponen skeleton:
  - Latar blok `surface #1A1A1A`, tanpa border/shadow; radius sesuai komponen aslinya.
  - Animasi shimmer: gradient `linear-gradient(90deg, #1A1A1A 0%, #242424 50%, #1A1A1A 100%)`,
    `background-size: 200% 100%`, durasi 1.4s ease-in-out infinite.
  - `@media (prefers-reduced-motion: reduce)` → tanpa animasi (blok statis `surface #1A1A1A`).
  - Mobile 390px: grid 2 kolom (`grid-template-columns: repeat(2, minmax(0,1fr))`, gap 16px), hero tinggi 320px.

### Aksesibilitas & teks
- Elemen skeleton `aria-hidden="true"`; container section yang sedang memuat diberi `aria-busy="true"`.
- Judul seksi ("In Season", "Top Anime") tetap teks asli (bukan skeleton) supaya struktur heading langsung ada.
- Tidak ada teks "Loading..." yang terlihat; status bisa diumumkan lewat `aria-live="polite"` pada wrapper
  setelah data siap (opsional).

### Kriteria selesai
- Dengan `ANILIST_FALLBACK=false` dan Jikan timeout, beranda menampilkan skeleton < 1 detik, lalu terisi data
  ketika API menjawab atau menampilkan pesan gagal yang ramah (sudah ada di hero kosong).
