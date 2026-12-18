# REST API Anime Vibe

Dokumentasi **REST API milik aplikasi sendiri** (bagian E). Ini berbeda dengan API publik eksternal
Jikan/AniList yang dikonsumsi di sisi server oleh `JikanService`/`AniListService` (bagian C).

Semua respons memakai format JSON Laravel API Resource. Base URL lokal: `http://127.0.0.1:8000`
(sesuaikan dengan `APP_URL`/domain deploy).

## Ringkasan endpoint

| Method | URL | Nama route | Auth | Throttle | Status sukses | Status error |
|---|---|---|---|---|---|---|
| GET | `/api/anime` | `api.anime.index` | Tidak ada (publik, read-only) | 60 req/menit per IP | 200 | 429 |
| GET | `/api/anime/{anime}` | `api.anime.show` | Tidak ada (publik, read-only) | 60 req/menit per IP | 200 | 404, 429 |

- Tidak ada endpoint tulis (`POST/PUT/DELETE`) di `/api/*`. Semua perubahan data lewat aplikasi web
  yang dilindungi `auth`, `role:admin`, dan Gate.
- `{anime}` adalah `id` numerik. Nilai bukan angka dianggap route tidak ditemukan (404 JSON).
- Throttle dihitung per IP untuk kedua endpoint (grup yang sama). Saat melampaui batas, respons 429
  dengan header `Retry-After` dan body `{"message":"Too Many Requests"}` (pesan bawaan Laravel).
- CORS: `config/cors.php` mengizinkan `api/*` dari origin mana pun tanpa kredensial
  (`supports_credentials=false`), sesuai sifat API read-only publik.

## GET `/api/anime`

Daftar anime master dengan paginasi. Relasi `ulasan` **tidak** dimuat di daftar (payload ringan,
tidak ada data pengguna).

### Parameter query

| Nama | Tipe | Default | Keterangan |
|---|---|---|---|
| `q` | string | - | Cari potongan teks pada `judul` atau `judul_alternatif` (LIKE `%q%`). |
| `genre` | string | - | Filter `genre` LIKE `%genre%` (cocok untuk sebagian nama genre). |
| `per_page` | integer | `20` | Jumlah item per halaman. Clamp `1`-`100`; nilai non-angka memakai default `20`. |
| `page` | integer | `1` | Halaman yang diminta (paginasi Laravel). |

Urutan data: `judul` ASC. Parameter yang dikirim (`q`, `genre`, `per_page`) ikut terbawa di `links`/

### Respons 200 (sukses)

```json
{
  "data": [
    {
      "id": 1,
      "mal_id": null,
      "judul": "Frieren",
      "judul_alternatif": "Sousou no Frieren",
      "tahun": 2023,
      "tipe": "TV",
      "status_tayang": "Finished",
      "musim": "fall",
      "studio": "Madhouse",
      "genre": "Adventure, Drama",
      "genre_list": ["Adventure", "Drama"],
      "skor": 9.3,
      "episode": 28,
      "sinopsis": "Contoh sinopsis.",
      "poster_url": "https://cdn.example.com/frieren.jpg",
      "trailer_youtube_id": null,
      "created_at": "2026-12-18T05:48:35.000000Z"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8123/api/anime?per_page=5&page=1",
    "last": "http://127.0.0.1:8123/api/anime?per_page=5&page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "links": [
      {"url": null, "label": "&laquo; Previous", "page": null, "active": false},
      {"url": "http://127.0.0.1:8123/api/anime?per_page=5&page=1", "label": "1", "page": 1, "active": true},
      {"url": null, "label": "Next &raquo;", "page": null, "active": false}
    ],
    "path": "http://127.0.0.1:8123/api/anime",
    "per_page": 5,
    "to": 1,
    "total": 1
  }
}
```

### Respons 200 (hasil kosong)

Query yang tidak cocok tetap 200 dengan `data: []`, `meta.total: 0`, `meta.from: null`, `meta.to: null`.

```json
{
  "data": [],
  "links": {
    "first": "http://127.0.0.1:8123/api/anime?q=zzzz&page=1",
    "last": "http://127.0.0.1:8123/api/anime?q=zzzz&page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": null,
    "last_page": 1,
    "links": [
      {"url": null, "label": "&laquo; Previous", "page": null, "active": false},
      {"url": "http://127.0.0.1:8123/api/anime?q=zzzz&page=1", "label": "1", "page": 1, "active": true},
      {"url": null, "label": "Next &raquo;", "page": null, "active": false}
    ],
    "path": "http://127.0.0.1:8123/api/anime",
    "per_page": 20,
    "to": null,
    "total": 0
  }
}
```

### Paginasi

`per_page=10&page=2` pada 25 data menghasilkan `meta.current_page: 2`, `meta.last_page: 3`,
`meta.per_page: 10`, `meta.total: 25`, `meta.from: 11`, `meta.to: 20`, 10 item di `data`;
`links.prev` menunjuk `page=1`, `links.next` dan `links.last` menunjuk `page=3`.

### Respons 429 (rate limit)

Terjadi pada permintaan ke-61 dalam satu menit dari IP yang sama.

```json
{"message": "Too Many Requests"}
```

Header: `Retry-After` (detik sampai boleh mencoba lagi), `X-RateLimit-Limit`, `X-RateLimit-Remaining`.

## GET `/api/anime/{anime}`

Detail satu anime beserta daftar ulasan (termasuk nama pengguna dan URL foto ulasan).

| Parameter path | Tipe | Keterangan |
|---|---|---|
| `anime` | integer | `id` anime (bukan `mal_id`). |

### Respons 200 (sukses)

```json
{
  "data": {
    "id": 1,
    "mal_id": null,
    "judul": "Frieren",
    "judul_alternatif": "Sousou no Frieren",
    "tahun": 2023,
    "tipe": "TV",
    "status_tayang": "Finished",
    "musim": "fall",
    "studio": "Madhouse",
    "genre": "Adventure, Drama",
    "genre_list": ["Adventure", "Drama"],
    "skor": 9.3,
    "episode": 28,
    "sinopsis": "Contoh sinopsis.",
    "poster_url": "https://cdn.example.com/frieren.jpg",
    "trailer_youtube_id": null,
    "ulasan": [
      {
        "id": 1,
        "rating": 10,
        "tanggal_tonton": "2024-03-01",
        "komentar": "Luar biasa",
        "foto_hasil_url": "http://127.0.0.1:8123/storage/ulasan/contoh.jpg",
        "pengguna": "Admin Verifikasi",
        "created_at": "2026-12-18T05:48:35.000000Z"
      }
    ],
    "created_at": "2026-12-18T05:48:35.000000Z"
  }
}
```

`ulasan` selalu array (kosong bila belum ada ulasan). `foto_hasil_url` bernilai `null` bila ulasan
tidak punya foto.

### Respons 404 (tidak ditemukan)

`id` tidak ada di tabel `anime`:

```json
{"message": "Anime tidak ditemukan."}
```

`id` bukan angka (mis. `/api/anime/abc`): 404 JSON dari router Laravel dengan bentuk
`{"message": "..."}` (tanpa trace bila `APP_DEBUG=false`).

## Field resource

### `AnimeResource` (`app/Http/Resources/AnimeResource.php`)

| Field | Tipe | Keterangan |
|---|---|---|
| `id` | integer | Primary key lokal. |
| `mal_id` | integer\|null | ID MyAnimeList (null untuk baris dump yang belum tersinkron). |
| `judul` | string | Judul utama. |
| `judul_alternatif` | string\|null | Judul alternatif. |
| `tahun` | integer\|null | Tahun rilis. |
| `tipe` | string\|null | TV, Movie, OVA, dst. |
| `status_tayang` | string\|null | Status tayang. |
| `musim` | string\|null | winter/spring/summer/fall. |
| `studio` | string\|null | Studio. |
| `genre` | string\|null | Genre mentah dipisah koma. |
| `genre_list` | array<string> | Genre hasil pecah `genre`. |
| `skor` | number\|null | Skor publik 0-10 (cast float). |
| `episode` | integer\|null | Total episode. |
| `sinopsis` | string\|null | Sinopsis. |
| `poster_url` | string\|null | URL poster eksternal atau URL absolut upload `.../storage/posters/...`. |
| `trailer_youtube_id` | string\|null | ID video YouTube. |
| `ulasan` | array | **Hanya ada di detail** (`whenLoaded`), berisi `UlasanResource`. |
| `created_at` | string | ISO-8601 UTC. |

### `UlasanResource` (`app/Http/Resources/UlasanResource.php`)

| Field | Tipe | Keterangan |
|---|---|---|
| `id` | integer | Primary key ulasan. |
| `rating` | integer | 1-10. |
| `tanggal_tonton` | string\|null | `YYYY-MM-DD`. |
| `komentar` | string\|null | Maks 1000 karakter. |
| `foto_hasil_url` | string\|null | URL absolut `.../storage/ulasan/<hash>.<ext>`. |
| `pengguna` | string\|null | Nama pengguna (`users.name`), hanya saat relasi `user` dimuat. |
| `created_at` | string | ISO-8601 UTC. |

Field yang **tidak pernah** dikirim resource: `password`, `remember_token`, `email`, `user_id`,
token reset, API key, atau secret lain. Daftar anime juga tidak memuat data pengguna/ulasan.

## Contoh curl

```bash
# Daftar anime (halaman 1, 20 per halaman)
curl -s http://127.0.0.1:8000/api/anime

# Cari + filter genre + batasi 5 item
curl -s "http://127.0.0.1:8000/api/anime?q=frieren&genre=Adventure&per_page=5"

# Halaman 2
curl -s "http://127.0.0.1:8000/api/anime?per_page=10&page=2"

# Detail anime id 1
curl -s http://127.0.0.1:8000/api/anime/1

# 404 JSON
curl -s -i http://127.0.0.1:8000/api/anime/999999

# Kode status saja
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/api/anime
```

## Status code

| Kode | Kapan |
|---|---|
| 200 | Permintaan sukses (termasuk hasil kosong). |
| 404 | `{anime}` tidak ada / bukan angka. |
| 429 | Melebihi 60 permintaan/menit per IP. |

## Implementasi

- Route: `routes/api.php` (prefix `/api` otomatis dari `bootstrap/app.php`).
- Controller: `app/Http/Controllers/Api/AnimeApiController.php`.
- Resource: `app/Http/Resources/AnimeResource.php`, `app/Http/Resources/UlasanResource.php`.
- Test: `tests/Feature/ApiTest.php`, `tests/Unit/BerkasPublikTest.php`.
