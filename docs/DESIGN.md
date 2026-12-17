---
version: alpha
name: AniVibe
description: Dark, minimal anime catalog and personal watchlist inspired by Sorai, with a violet accent, Bebas Neue display type, Bitcount wordmark, and Plus Jakarta Sans UI text.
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

Tujuh layar desktop 1440px sudah dirancang di Figma: Home, Catalog, Anime
Detail, My List, Add to List Modal, Sign In, Sign Up.

## Colors

- **Primary (#7C3AED):** aksi utama (tombol primer, pill aktif, progress bar,
  underline tab aktif) dan titik fokus. Teks #F9F9F9 di atasnya 5.4:1 (lolos
  WCAG AA).
- **Primary Hover (#6D28D9):** state hover/active dari tombol primer.
- **Primary Text (#A78BFA):** teks aksen di atas latar gelap (eyebrow, link
  "View all", "Forgot password?", "Sign up"); kontras 7.0:1 terhadap background.
- **Primary Soft (#201633):** latar badge/eyebrow dan avatar inisial. Di Figma
  berupa rgba(124, 58, 237, 0.16); #201633 adalah hasil komposisinya di atas
  Background #0F0F0F (kontras teks Primary Text di atasnya 6.3:1).
- **Background (#0F0F0F):** latar halaman utama.
- **Footer (#0A0A0A):** latar footer dan panel visual halaman auth.
- **Surface (#1A1A1A):** kartu, baris list, stat card, modal.
- **Surface Alt (#242424):** tombol sekunder, chip genre, badge, input stepper,
  status pill.
- **Border (#2D2D2D):** hanya untuk garis pemisah tipis (divider modal, garis
  footer), bukan untuk kartu.
- **Input (#1F1F1F):** latar field input dan kotak search.
- **Text Primary (#F9F9F9):** teks utama dan judul.
- **Text Secondary (#9CA3AF):** metadata, label field, teks pendukung, ikon.
- **Text Disabled (#4B5563):** urutan ranking, placeholder redup, teks kecil non-esensial.
- **Star (#FBBF24):** ikon bintang dan skor rating.
- **Status Airing (#22C55E):** titik status "Watching" / "airing".
- **Status Upcoming (#3B82F6):** titik status "Completed" / "upcoming".
- **Scrim (rgba(0, 0, 0, 0.55)):** latar badge di atas poster dan overlay modal.

## Typography

Display memakai Bebas Neue (selalu kapital, tinggi sempit) untuk memberi
karakter poster anime. Wordmark "AniVibe" memakai Bitcount Light 28px sebagai
satu-satunya pemakaian Bitcount. Semua teks lainnya memakai Plus Jakarta Sans
dengan skala: `body-large` 16px untuk paragraf, `body-base` 15px untuk teks
umum, `body-small` 13px untuk metadata, `label-semibold` 15px untuk tombol dan
menu, `label-caps` 12px (tracking 1.2px, uppercase) untuk eyebrow dan heading
kolom, `caption` 12px untuk tahun/jumlah episode, dan `score` 14px ExtraBold
untuk angka rating.

## Layout

- Kanvas desktop 1440px, konten 1280px di tengah dengan gutter 80px kiri-kanan.
- Navbar tinggi 72px, logo mulai 32px dari tepi kiri dan elemen kanan berakhir
  32px dari tepi kanan (simetris).
- Ritme vertikal: 48-64px antar section, 24-32px antar header section dan
  kontennya, 8-16px di dalam komponen.
- Grid katalog dan section In Season: 6 kolom kartu poster (lebar 193px, poster
  193x270px, jarak 22-24px).
- Halaman auth memakai split screen: panel form 640px di kiri, panel visual
  poster 800px di kanan.

## Elevation & Depth

Tidak ada box-shadow. Kedalaman dibentuk lewat perbedaan warna permukaan
(background -> surface -> surface-alt), scrim di atas poster, dan gradient
linear gelap di atas backdrop hero/banner untuk menjaga keterbacaan teks.
Gradient memakai warna background (#0F0F0F) dengan alpha bertingkat.

## Shapes

Radius kecil untuk kontrol (6-8px: badge, tombol, input), 10px untuk poster dan
baris episode, 12px untuk kartu list/stat, 16px untuk kartu CTA dan modal,
serta `full` (pill) untuk chip genre, pill filter, status pill, avatar, dan
toggle. Poster dan kartu tanpa border.

## Components

- `button-primary`: satu-satunya aksi utama per layar (Sign up, Add to My List,
  Create free account, Sign in, Add Anime, Save to List). Tinggi 44px.
- `button-secondary`: aksi pendamping (View Detail, Watch Trailer, Continue
  with Google, Cancel, Sign in di CTA).
- `card-poster`: poster 193x270 radius 10px dengan gradient scrim di bawah,
  badge format di kanan atas, badge skor bintang di kiri bawah, judul Bebas Neue
  (maks 2 baris, hug) dan meta tahun/eps 13px di bawahnya.
- `chip-genre`: pill Surface Alt untuk genre (Action, Drama, Fantasy).
- `header-badge`: badge kecil (#129 RANKING, TV, FINISHED).
- `nav` / `nav-link` / `nav-link-active`: navbar gelap; item aktif putih,
  lainnya Text Secondary. Guest: search, Sign in, Sign up. Auth: search, My List
  aktif, avatar inisial + nama.
- `link-accent`: tautan "View all", "View all episodes", "Forgot password?".
- `input`: field 48px radius 8px, ikon kiri 16px, label caps di atasnya.
- `checkbox`: kotak 18px radius 6px; state tercentang memakai Primary.
- `tab-active`: underline 24x2px Primary di bawah tab yang aktif.
- `stat-card`: 8 ringkasan di My List (total, watching, completed, planning, on
  hold, dropped, mean score, episodes).
- `list-row`: baris My List berisi poster 54x76, judul + meta, progress bar
  (track Surface Alt, fill Primary) dengan stepper, status pill dengan titik
  warna, skor bintang, dan ikon hati favorit.
- `episode-row`: baris episode di Detail (nomor Bebas Neue, judul, tanggal, play
  button).
- `modal`: dialog 500px radius 16px di atas scrim untuk Add to My List.
- `footer`: latar Footer dengan 4 kolom link dan baris legal.

Semua pasangan teks/latar komponen lolos WCAG AA. Tombol Primary memakai
#7C3AED dengan teks #F9F9F9 (5.4:1); teks aksen di atas Background memakai
#A78BFA (7.0:1); teks sekunder #9CA3AF di atas Surface/Surface Alt tetap di
atas 4.5:1. Hindari mengembalikan Primary ke #8B5CF6 karena kontras teks putih
turun ke 4.0:1.

## Do's and Don'ts

- **Do** pakai `{colors.primary}` untuk aksi utama; jangan tambah warna aksen lain.
- **Do** pakai `{colors.primaryText}` untuk teks aksen di atas latar gelap.
- **Do** pertahankan judul Bebas Neue kapital dan body Plus Jakarta Sans.
- **Do** pakai poster asli dari katalog Jikan/AniList, bukan placeholder kotak.
- **Don't** beri border atau shadow pada kartu; bedakan permukaan lewat warna.
- **Don't** pakai warna merah/orange aksen (itu milik referensi Sorai, bukan AniVibe).
- **Don't** pakai Bitcount untuk teks selain wordmark logo.
- **Don't** pakai lebih dari satu tombol Primary dalam satu area aksi.
- **Don't** menaruh teks sekunder di atas gambar tanpa scrim/gradient.
