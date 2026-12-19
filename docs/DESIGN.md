---
version: alpha
name: AniVibe
description: Dark, minimal anime catalog and personal watchlist inspired by Sorai, with a violet accent, Bebas Neue display type, Bitcount wordmark, and Plus Jakarta Sans UI text; desktop 1440px and mobile 390px Figma frames.
colors:
  primary: "#7C3AED"
  primaryHover: "#6D28D9"
  primaryText: "#A78BFA"
  primarySoft: "#201633"
  background: "#0F0F0F"
  footer: "#0A0A0A"
  surface: "#1A1A1A"
  surfaceAlt: "#242424"
  border: "#2D2D2D"
  input: "#1F1F1F"
  textPrimary: "#F9F9F9"
  textSecondary: "#9CA3AF"
  textDisabled: "#4B5563"
  star: "#FBBF24"
  statusAiring: "#22C55E"
  statusUpcoming: "#3B82F6"
  scrim: "rgba(0, 0, 0, 0.55)"
typography:
  display-hero:
    fontFamily: Bebas Neue
    fontSize: 112px
    fontWeight: 400
    lineHeight: 0.96
  display-h1:
    fontFamily: Bebas Neue
    fontSize: 72px
    fontWeight: 400
    lineHeight: 1.0
  display-h2:
    fontFamily: Bebas Neue
    fontSize: 44px
    fontWeight: 400
    lineHeight: 1.05
  display-h3:
    fontFamily: Bebas Neue
    fontSize: 30px
    fontWeight: 400
    lineHeight: 1.1
  display-title:
    fontFamily: Bebas Neue
    fontSize: 20px
    fontWeight: 400
    lineHeight: 1.15
  mobile-hero:
    fontFamily: Bebas Neue
    fontSize: 40px
    fontWeight: 400
    lineHeight: 1.05
  mobile-h1:
    fontFamily: Bebas Neue
    fontSize: 34px
    fontWeight: 400
    lineHeight: 1.05
  mobile-section:
    fontFamily: Bebas Neue
    fontSize: 26px
    fontWeight: 400
    lineHeight: 1.1
  mobile-card-title:
    fontFamily: Bebas Neue
    fontSize: 17px
    fontWeight: 400
    lineHeight: 1.12
  brand-wordmark:
    fontFamily: Bitcount
    fontSize: 28px
    fontWeight: 300
    lineHeight: 1.0
  body-large:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: 400
    lineHeight: 1.65
  body-base:
    fontFamily: Plus Jakarta Sans
    fontSize: 15px
    fontWeight: 400
    lineHeight: 1.6
  body-small:
    fontFamily: Plus Jakarta Sans
    fontSize: 13px
    fontWeight: 400
    lineHeight: 1.5
  label-semibold:
    fontFamily: Plus Jakarta Sans
    fontSize: 15px
    fontWeight: 600
    lineHeight: 1.4
  label-bold:
    fontFamily: Plus Jakarta Sans
    fontSize: 13px
    fontWeight: 700
    lineHeight: 1.4
  label-caps:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: 700
    lineHeight: 1.4
    letterSpacing: "1.2px"
  caption:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: 500
    lineHeight: 1.4
    letterSpacing: "0.8px"
  score:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: 800
    lineHeight: 1.2
rounded:
  sm: 6px
  md: 8px
  lg: 10px
  xl: 12px
  2xl: 16px
  full: 999px
spacing:
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 32px
  2xl: 48px
  3xl: 64px
  gutter: 80px
  content: 1280px
  page: 1440px
  nav: 72px
  mobileGutter: 16px
  touch: 44px
  mobileTopbar: 56px
  mobileNav: 64px
  mobileSheet: 390px
  drawer: 300px
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.label-semibold}"
    rounded: "{rounded.md}"
    padding: 12px
    height: 44px
  button-primary-hover:
    backgroundColor: "{colors.primaryHover}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.md}"
  button-secondary:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.label-semibold}"
    rounded: "{rounded.md}"
    padding: 12px
    height: 44px
  chip-genre:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.caption}"
    rounded: "{rounded.full}"
    padding: 6px
  card-poster:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.display-title}"
    rounded: "{rounded.lg}"
  score-badge:
    backgroundColor: "{colors.scrim}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.score}"
    rounded: "{rounded.sm}"
    padding: 5px
  header-badge:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.label-caps}"
    rounded: "{rounded.sm}"
    padding: 5px
  eyebrow-badge:
    backgroundColor: "{colors.primarySoft}"
    textColor: "{colors.primaryText}"
    typography: "{typography.label-caps}"
    rounded: "{rounded.full}"
    padding: 5px
  avatar:
    backgroundColor: "{colors.primarySoft}"
    textColor: "{colors.primaryText}"
    typography: "{typography.label-bold}"
    rounded: "{rounded.full}"
    size: 36px
  divider:
    backgroundColor: "{colors.border}"
    height: 1px
  rank-number:
    textColor: "{colors.textDisabled}"
    typography: "{typography.display-h3}"
  score-star:
    textColor: "{colors.star}"
    typography: "{typography.score}"
  status-dot-airing:
    backgroundColor: "{colors.statusAiring}"
    rounded: "{rounded.full}"
    size: 7px
  status-dot-upcoming:
    backgroundColor: "{colors.statusUpcoming}"
    rounded: "{rounded.full}"
    size: 7px
  nav:
    backgroundColor: "{colors.background}"
    textColor: "{colors.textPrimary}"
    height: 72px
  nav-link:
    textColor: "{colors.textSecondary}"
    typography: "{typography.label-semibold}"
  nav-link-active:
    textColor: "{colors.textPrimary}"
    typography: "{typography.label-semibold}"
  link-accent:
    textColor: "{colors.primaryText}"
    typography: "{typography.label-semibold}"
  footer:
    backgroundColor: "{colors.footer}"
    textColor: "{colors.textSecondary}"
  input:
    backgroundColor: "{colors.input}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.body-small}"
    rounded: "{rounded.md}"
    padding: 14px
    height: 48px
  checkbox:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textSecondary}"
    rounded: "{rounded.sm}"
    size: 18px
  tab-active:
    backgroundColor: "{colors.primary}"
    rounded: "{rounded.full}"
  stat-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 16px
  list-row:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 12px
  episode-row:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.lg}"
    padding: 12px
  progress-track:
    backgroundColor: "{colors.surfaceAlt}"
    rounded: "{rounded.full}"
  progress-fill:
    backgroundColor: "{colors.primary}"
    rounded: "{rounded.full}"
  modal:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.2xl}"
    padding: 26px
  topbar-mobile:
    backgroundColor: "{colors.background}"
    textColor: "{colors.textPrimary}"
    height: 56px
    padding: 16px
  burger-button:
    backgroundColor: "{colors.background}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.full}"
    size: 44px
  bottom-nav:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textSecondary}"
    height: 64px
  bottom-nav-active:
    backgroundColor: "{colors.primarySoft}"
    textColor: "{colors.primaryText}"
    rounded: "{rounded.full}"
    height: 28px
    width: 48px
  search-field-mobile:
    backgroundColor: "{colors.input}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.body-small}"
    rounded: "{rounded.md}"
    padding: 12px
    height: 44px
  filter-pill:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.label-bold}"
    rounded: "{rounded.full}"
    padding: 14px
    height: 36px
  filter-pill-active:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.full}"
  card-poster-small:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.mobile-card-title}"
    rounded: "{rounded.lg}"
    width: 132px
  card-poster-grid:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.mobile-card-title}"
    rounded: "{rounded.lg}"
    width: 173px
  status-pill:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.label-semibold}"
    rounded: "{rounded.full}"
    padding: 8px
    height: 34px
  status-pill-active:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.full}"
  stat-card-mobile:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 12px
    height: 76px
  list-row-mobile:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 12px
  stepper-button-mobile:
    backgroundColor: "{colors.surfaceAlt}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.full}"
    size: 44px
  stepper-value-mobile:
    backgroundColor: "{colors.input}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.label-semibold}"
    rounded: "{rounded.md}"
    width: 52px
    height: 44px
  bottom-sheet:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.2xl}"
    padding: 20px
  textarea:
    backgroundColor: "{colors.input}"
    textColor: "{colors.textSecondary}"
    typography: "{typography.body-small}"
    rounded: "{rounded.md}"
    padding: 12px
  toggle-on:
    backgroundColor: "{colors.primary}"
    rounded: "{rounded.full}"
    width: 44px
    height: 26px
  drawer-panel:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.2xl}"
    width: 300px
  drawer-item:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    typography: "{typography.label-semibold}"
    rounded: "{rounded.lg}"
    padding: 12px
    height: 48px
  drawer-item-active:
    backgroundColor: "{colors.primarySoft}"
    textColor: "{colors.primaryText}"
    rounded: "{rounded.lg}"
  episode-row-mobile:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 12px
    height: 56px
  review-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.textPrimary}"
    rounded: "{rounded.xl}"
    padding: 14px
---

## Overview

AniVibe adalah aplikasi katalog dan pelacak anime pribadi dengan identitas
dark minimal ala Sorai: latar hampir hitam, poster besar, tipografi judul
tegas, tanpa border dekoratif dan tanpa bayangan. Warna aksen violet dipakai
hemat hanya untuk aksi utama dan penanda aktif.

Tiga peran tipografi:
- Bebas Neue untuk judul, nama anime, angka besar (display).
- Bitcount Light untuk wordmark "AniVibe" saja.
- Plus Jakarta Sans untuk seluruh teks UI (body, label, caption, skor).

Tujuh layar desktop 1440px sudah dirancang di Figma pada halaman "AniVibe · Desktop 1440":
00 Design Tokens, Home, Catalog, Anime Detail, My List, Add to List Modal,
Sign In, Sign Up, plus strip 7 komponen.

Delapan layar mobile 390px sudah dirancang di halaman "AniVibe · Mobile 390":
Home, Katalog, Detail Anime, Daftar Saya, Modal Tambah ke Daftar (bottom
sheet), Masuk, Daftar, dan Menu Drawer (menu burger), plus komponen
`Card/PosterSmall` dan `Card/PosterGrid`. Semua label tampilan mobile memakai
bahasa Indonesia dan token warna yang sama dengan desktop.

## Colors

- **Primary (#7C3AED):** aksi utama (tombol primer, pill filter aktif, pill
  status aktif, progress bar, underline tab aktif) dan titik fokus. Teks
  #F9F9F9 di atasnya 5.4:1 (lolos WCAG AA).
- **Primary Hover (#6D28D9):** state hover/active dari tombol primer.
- **Primary Text (#A78BFA):** teks aksen di atas latar gelap (eyebrow, link
  "Lihat semua", "Lupa kata sandi?", "Daftar", tab bottom nav yang aktif);
  kontras 7.0:1 terhadap background.
- **Primary Soft (#201633):** latar badge/eyebrow, avatar inisial, pill tab
  bottom nav aktif, dan item drawer aktif. Di Figma berupa
  rgba(124, 58, 237, 0.16); #201633 adalah hasil komposisinya di atas
  Background #0F0F0F (kontras teks Primary Text di atasnya 6.3:1).
- **Background (#0F0F0F):** latar halaman utama, top bar mobile, dan banner
  auth mobile.
- **Footer (#0A0A0A):** latar footer dan panel visual halaman auth.
- **Surface (#1A1A1A):** kartu, baris list, stat card, modal, bottom sheet,
  panel drawer, dan bottom nav.
- **Surface Alt (#242424):** tombol sekunder, chip genre, badge, input
  stepper, status pill, pill filter mobile, dan kartu opsi non-aktif.
- **Border (#2D2D2D):** hanya untuk garis pemisah tipis (divider, garis footer,
  garis atas bottom nav, outline textarea), bukan untuk kartu.
- **Input (#1F1F1F):** latar field input, kotak search, stepper value, dan
  textarea.
- **Text Primary (#F9F9F9):** teks utama, judul, label tab aktif.
- **Text Secondary (#9CA3AF):** metadata, label field, teks pendukung, ikon
  non-aktif, label pill status non-aktif.
- **Text Disabled (#4B5563):** elemen dekoratif (pemisah, elipsis, tombol
  prev yang non-aktif).
- **Star (#FBBF24):** ikon bintang dan skor rating.
- **Status Airing (#22C55E):** titik status "Sedang Ditonton" / "airing" di
  pill daftar.
- **Status Upcoming (#3B82F6):** titik status "Selesai" / "upcoming" di pill
  daftar.
- **Scrim (rgba(0, 0, 0, 0.55)):** latar badge di atas poster, overlay modal,
  scrim bottom sheet, dan scrim di belakang drawer.

## Typography

Display memakai Bebas Neue (selalu kapital, tinggi sempit) untuk memberi
karakter poster anime. Wordmark "AniVibe" memakai Bitcount Light sebagai
satu-satunya pemakaian Bitcount; ukuran menyesuaikan wadah: 28px di desktop,
22px di top bar mobile, 24px di drawer dan footer, 30px di banner auth
mobile. Semua teks lainnya memakai Plus Jakarta Sans dengan skala:
`body-large` 16px untuk paragraf, `body-base` 15px untuk teks umum,
`body-small` 13px untuk metadata, `label-semibold` 15px untuk tombol dan menu
(14-15px di tombol mobile, 13px di pill status), `label-caps` 12px (tracking
1.2px, uppercase) untuk eyebrow dan heading kolom (11px di mobile), `caption`
12px untuk tahun/jumlah episode (11px di mobile), dan `score` 14px ExtraBold
untuk angka rating.

Mobile menambah empat style display turunan Bebas Neue agar judul tidak
memakan layar: `mobile-hero` 40px (judul hero Home), `mobile-h1` 34px (judul
halaman dan judul Detail), `mobile-section` 26px (heading section dan angka
episode/ranking), serta `mobile-card-title` 17px (judul kartu poster, baris
list, dan item drawer). Body, label, caption, dan skor tetap memakai style
Plus Jakarta Sans yang sama dengan desktop.

## Layout

- Kanvas desktop 1440px, konten 1280px di tengah dengan gutter 80px kiri-kanan.
- Navbar desktop tinggi 72px, logo mulai 32px dari tepi kiri dan elemen kanan
  berakhir 32px dari tepi kanan (simetris).
- Ritme vertikal desktop: 48-64px antar section, 24-32px antar header section
  dan kontennya, 8-16px di dalam komponen.
- Grid katalog dan section In Season desktop: 6 kolom kartu poster (lebar
  193px, poster 193x270px, jarak 22-24px).
- Halaman auth desktop memakai split screen: panel form 640px di kiri, panel
  visual poster 800px di kanan.
- Mobile memakai kanvas 390px dengan gutter 16px (konten 358px) dan tinggi
  frame mengikuti isi (hug); layar penuh 390x844 dipakai untuk modal, auth,
  dan drawer.
- Top bar mobile 56px: tombol burger 44px di kiri, wordmark 22px di sampingnya,
  lalu aksi di kanan (tombol search 44px, plus avatar 32px untuk user login).
  Tidak ada link navigasi inline di top bar mobile.
- Bottom nav mobile 64px berisi 4 tab (ikon 18px di dalam pill 48x28 + label
  11px): Beranda, Katalog, Daftar Saya, Profil untuk user login; Beranda,
  Katalog, Masuk, Daftar untuk tamu. Tab aktif memakai pill accent soft dengan
  ikon dan label Primary Text.
- Menu burger membuka drawer kiri 300px di atas scrim: header wordmark + tombol
  tutup, kartu profil, grup JELAJAHI (Beranda, Populer, Musim, Akan Datang,
  Sedang Tayang, Daftar Saya), divider, dan grup AKUN (Profil, Keluar). Halaman
  Musim, Akan Datang, dan Sedang Tayang diakses dari drawer, bukan dari bottom
  nav.
- Home mobile: hero 390x480 dengan gradient bawah, carousel horizontal poster
  (kartu 132px, poster 132x185, terlihat 2,5 kartu) untuk Musim Ini, dan Anime
  Teratas berupa list 1 kolom (baris 64px, thumb 40x56, skor di kanan). Footer
  ringkas 2 kolom diikuti bottom nav.
- Katalog mobile: judul halaman, search field 44px, baris filter pill scroll
  horizontal, baris jumlah hasil + tombol urutkan, grid 2 kolom kartu 173px
  (poster 173x242), lalu pagination Prev/Next "1 / 1404".
- Detail Anime mobile: banner 390x260 dengan tombol kembali 40px dan badge di
  kanan bawah, poster 96x134 overlap ke bawah banner, judul + meta di kanan
  poster, chip genre scroll horizontal, tombol aksi 222px + 126px, karakter
  scroll (avatar 56px), episode row 56px, carousel Anime Terkait, kartu ulasan,
  lalu bottom nav.
- Daftar Saya mobile: 8 stat card grid 2x4 (175x76), tab status scroll
  horizontal, search + tombol urutkan, kartu list bertumpuk (poster 54x76,
  status pill + skor, tombol favorit 40px, progress bar 6px, stepper 44px).
- Modal Tambah ke Daftar mobile berupa bottom sheet lebar 390px (radius 16px
  hanya di sudut atas, handle 40x4, padding 20px): kartu anime ringkas, pill
  STATUS (3 pill + 2 pill wrap dengan jarak 8px), grid skor 1-10 5x2 (44px),
  stepper episode 44px, toggle favorit, textarea catatan 76px, tombol Simpan
  ke Daftar lalu Batal full width.
- Auth mobile: banner artwork 390x160-180 dengan gradient ke Background dan
  wordmark 30px, form satu kolom gutter 24px, field 48px, tombol full width,
  tanpa panel visual split-screen desktop.

## Elevation & Depth

Tidak ada box-shadow. Kedalaman dibentuk lewat perbedaan warna permukaan
(background -> surface -> surface-alt), scrim di atas poster, dan gradient
linear gelap di atas backdrop hero/banner untuk menjaga keterbacaan teks.
Gradient memakai warna background (#0F0F0F) dengan alpha bertingkat. Di mobile,
bottom sheet dan drawer juga memakai scrim di belakang panelnya.

## Shapes

Radius kecil untuk kontrol (6-8px: badge, tombol, input), 10px untuk poster dan
baris episode, 12px untuk kartu list/stat, 16px untuk kartu CTA dan modal,
serta `full` (pill) untuk chip genre, pill filter, pill status, avatar, dan
toggle. Poster dan kartu tanpa border. Di mobile: bottom sheet radius 16px
hanya di sudut atas, panel drawer radius 16px hanya di sudut kanan, kartu
poster dan tombol tetap 10px/8px, seluruh pill filter/status tetap full.

## Components

- `button-primary`: satu-satunya aksi utama per layar (Buat akun gratis,
  Tambah ke Daftar Saya, Masuk, Buat akun, Simpan ke Daftar). Tinggi 44px.
- `button-secondary`: aksi pendamping (Lihat Detail, Trailer, Lanjutkan dengan
  Google, Batal, Masuk di CTA).
- `card-poster`: poster 193x270 radius 10px dengan gradient scrim di bawah,
  badge format di kanan atas, badge skor bintang di kiri bawah, judul Bebas Neue
  (maks 2 baris, hug) dan meta tahun/eps 13px di bawahnya.
- `chip-genre`: pill Surface Alt untuk genre (Adventure, Drama, Fantasy).
- `header-badge`: badge kecil (#129 RANKING, TV, SELESAI).
- `nav` / `nav-link` / `nav-link-active`: navbar desktop; item aktif putih,
  lainnya Text Secondary.
- `link-accent`: tautan "Lihat semua", "Lihat semua (28)", "Tulis ulasan",
  "Lupa kata sandi?", "Daftar".
- `input`: field 48px radius 8px, ikon kiri 16-18px, label caps di atasnya.
- `checkbox`: kotak 18px radius 6px; state tercentang memakai Primary.
- `tab-active`: underline 24x2px Primary di bawah tab yang aktif.
- `stat-card`: 8 ringkasan di Daftar Saya (total, sedang ditonton, selesai,
  belum ditonton, ditunda, dibatalkan, skor rata-rata, episode).
- `list-row`: baris Daftar Saya berisi poster 54x76, judul + meta, progress bar
  (track Surface Alt, fill Primary) dengan stepper, status pill dengan titik
  warna, skor bintang, dan ikon hati favorit.
- `episode-row`: baris episode di Detail (nomor Bebas Neue, judul, tanggal, play
  button).
- `modal`: dialog 500px radius 16px di atas scrim untuk Tambah ke Daftar.
- `footer`: latar Footer dengan 4 kolom link dan baris legal.
- `topbar-mobile` / `burger-button`: top bar mobile 56px dengan tombol burger
  44px di kiri, wordmark 22px, dan search 44px + avatar 32px di kanan.
- `bottom-nav` / `bottom-nav-active`: bar bawah mobile 64px, ikon 18px di dalam
  pill 48x28, label 11px; tab aktif memakai pill accent soft + Primary Text,
  latar Surface dengan garis atas Border 1px.
- `search-field-mobile`: field 44px radius 8px latar Input dengan ikon search
  18px dan placeholder Text Secondary.
- `filter-pill` / `filter-pill-active`: pill filter 36px radius full, padding
  horizontal 14px, teks 13px Bold; aktif memakai Primary dan teks putih.
- `card-poster-small` / `card-poster-grid`: komponen Figma `Card/PosterSmall`
  (132px, poster 132x185) dan `Card/PosterGrid` (173px, poster 173x242) dengan
  properti Title, Meta, Score, Format; badge format 38-40x22 di kanan atas,
  badge skor 58x22 di kiri bawah, judul Bebas Neue `mobile-card-title`.
- `status-pill` / `status-pill-active`: pill status di modal Tambah ke Daftar
  (tinggi 34px, padding 8/11px, teks 13px SemiBold): aktif memakai Primary
  dengan teks putih, lainnya Surface Alt dengan teks Text Secondary. Sama
  seperti desktop, tanpa titik warna dan tanpa ikon centang.
- `stat-card-mobile`: kartu statistik 175x76 radius 12px berisi angka Bebas
  Neue 26px dan label caption 10px.
- `list-row-mobile`: kartu daftar bertumpuk berisi poster 54x76, judul, meta,
  status pill dengan titik warna, skor, tombol favorit 40px, progress bar 6px,
  dan stepper.
- `stepper-button-mobile` / `stepper-value-mobile`: tombol bulat 44px dan
  kotak nilai 52x44 untuk progress episode (target sentuh 44px).
- `bottom-sheet` / `textarea` / `toggle-on`: bottom sheet radius 16px sudut
  atas dengan handle 40x4, textarea catatan 76px radius 8px ber-outline Border,
  dan toggle aktif 44x26 dengan knob 20px.
- `drawer-panel` / `drawer-item` / `drawer-item-active`: panel drawer kiri
  300px berisi header, kartu profil, grup menu, divider, dan footer; item
  tinggi 48px dengan ikon 20px; item aktif memakai accent soft + Primary Text.
- `episode-row-mobile`: baris episode 56px radius 12px dengan nomor Bebas Neue,
  judul, tanggal, dan tombol play 36px.
- `review-card`: kartu ulasan radius 12px berisi avatar 32px, nama, tanggal,
  skor bintang, dan teks ulasan.

Semua pasangan teks/latar komponen lolos WCAG AA. Tombol Primary memakai
#7C3AED dengan teks #F9F9F9 (5.4:1); teks aksen di atas Background memakai
#A78BFA (7.0:1); teks sekunder #9CA3AF di atas Surface/Surface Alt tetap di
atas 4.5:1. Hindari mengembalikan Primary ke #8B5CF6 karena kontras teks putih
turun ke 4.0:1. Target sentuh mobile minimal 44px (tombol, burger, stepper,
input, bottom nav).

## Do's and Don'ts

- **Do** pakai `{colors.primary}` untuk aksi utama; jangan tambah warna aksen lain.
- **Do** pakai `{colors.primaryText}` untuk teks aksen di atas latar gelap.
- **Do** pertahankan judul Bebas Neue kapital dan body Plus Jakarta Sans.
- **Do** pakai poster asli dari katalog Jikan/AniList, bukan placeholder kotak.
- **Do** pakai drawer burger untuk halaman sekunder (Populer, Musim, Akan
  Datang, Sedang Tayang, Daftar Saya, Profil, Keluar); bottom nav tetap 4 tab.
- **Do** pakai style `mobile-*` untuk judul mobile dan carousel horizontal untuk
  daftar poster panjang.
- **Don't** beri border atau shadow pada kartu; bedakan permukaan lewat warna.
- **Don't** pakai warna merah/orange aksen (itu milik referensi Sorai, bukan AniVibe).
- **Don't** pakai Bitcount untuk teks selain wordmark logo.
- **Don't** pakai lebih dari satu tombol Primary dalam satu area aksi.
- **Don't** menaruh teks sekunder di atas gambar tanpa scrim/gradient.
- **Don't** menambah titik warna atau ikon centang pada pill STATUS di modal
  Tambah ke Daftar; cukup pill aktif Primary dan teks putih seperti desktop.
- **Don't** mengubah token warna/typography desktop saat menambah layar mobile;
  style mobile adalah tambahan berprefix `mobile-` dan `mobile-*` spacing.
