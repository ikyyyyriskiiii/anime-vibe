# Penjelasan Kode Peran C — Baris per Baris

Dokumen ini menjelaskan **kode** yang diubah/dibuat untuk peran C (C-1 s/d C-7):
setiap file dipecah per method, lalu per blok baris, lengkap dengan alasan teknisnya.
Dokumen belajar/konsep ada terpisah di `PENJELASAN_PERAN_C.md`.

Nomor baris mengacu ke isi file saat commit `3a54a7b` (18 Des 2026).

---

## 1. `app/Console/Commands/PerkayaAnimeKatalog.php` (baru, 246 baris)

Class command artisan `anime:perkaya`. Tugasnya: mengisi kolom kosong di tabel `anime`
dari data AniList. Berkas ini berisi 1 method publik (`handle`) dan 5 method privat.

### 1.1 Signature & opsi (baris 11–15)

```php
protected $signature = 'anime:perkaya
    {--limit=50 : Jumlah anime yang diproses}
    {--sleep=1 : Jeda (detik) antar request ke AniList}';
```

- `--limit` : batas jumlah baris target yang diambil dari DB dalam satu kali jalan.
- `--sleep` : jeda antar request (detik) untuk menjaga kuota AniList 30 poin/menit.

### 1.2 `handle()` — normalisasi opsi (baris 19–22)

```php
$limit = max(1, (int) $this->option('limit'));
$sleep = max(0, (float) $this->option('sleep'));
$berhasil = 0;
$diisi = 0;
```

- `max(1, ...)` mencegah `--limit=0`/negatif.
- `max(0, ...)` mencegah `--sleep` negatif sehingga `usleep()` tidak menerima nilai aneh.
- `$berhasil` menghitung baris yang benar-benar berubah; `$diisi` dideklarasikan tapi tidak
  dipakai lagi (sisa iterasi sebelumnya).

### 1.3 Pemilihan target dari DB (baris 24–38)

```php
$belum = Anime::query()
    ->where(function ($q) {
        $q->whereNull('mal_id')
            ->orWhere('mal_id', 0)
            ->orWhereNull('tipe')
            ->orWhereNull('status_tayang')
            ->orWhereNull('musim')
            ->orWhereNull('studio')
            ->orWhereNull('trailer_youtube_id');
    })
    ->orderByDesc('skor')
    ->orderBy('id')
    ->limit($limit)
    ->get()
    ->keyBy('id');
```

- Sub-query `where(...)` dikurung supaya `OR`-nya tidak bocor ke `orderBy/limit`.
- `mal_id = 0` ikut dianggap kosong (di data katalog ada baris ber-`mal_id` 0, bukan NULL).
- Baris terpilih adalah baris yang **minimal satu kolomnya masih kosong**.
- `orderByDesc('skor')` → anime berskor tinggi diproses duluan; `orderBy('id')` membuat urutan stabil.
- `keyBy('id')` mengubah Collection jadi map `id => Anime` supaya `unset($belum[$id])` cepat
  dan `$belum[$id]` langsung mengembalikan model.

Jika `$belum->isEmpty()` → cetak "Semua baris sudah lengkap." dan `return self::SUCCESS` (baris 40–44).

### 1.4 Membangun indeks pencocokan (baris 47–56)

```php
$judulMap = [];
$malMap = [];
foreach ($belum as $id => $anime) {
    foreach ($this->normalJudul([$anime->judul, $anime->judul_alternatif]) as $j) {
        $judulMap[$j][] = $id;
    }
    if ($anime->mal_id) {
        $malMap[(int) $anime->mal_id] = $id;
    }
}
```

- `judulMap` : judul ternormalisasi (lowercase, trim) → daftar id target. Satu judul bisa
  dipetakan ke beberapa id (kalau ada judul kembar), makanya nilainya array.
- `malMap` : `mal_id` → id. Dipakai untuk mencocokkan lebih dulu sebelum fallback ke judul.
  Baris dengan `mal_id = 0` tidak masuk `malMap` karena `if ($anime->mal_id)` false.

### 1.5 Pass 1 — crawl halaman AniList (baris 60–94)

```php
$halaman = 1;
$kosongBerturut = 0;
while ($belum->isNotEmpty() && $halaman <= 40) {
    $media = $anilist->halamanPopuler($halaman, 50, 'SCORE_DESC');
    if ($media === null) { $this->warn(...); break; }
    if ($media === []) { break; }

    $cocokHalaman = 0;
    foreach ($media as $kandidat) {
        $id = $this->cariIdCocok($kandidat, $belum, $malMap, $judulMap);
        if ($id !== null) {
            if ($this->isiMetadata($belum[$id], $kandidat)) { $berhasil++; }
            unset($belum[$id]);
            $cocokHalaman++;
        }
    }

    $kosongBerturut = $cocokHalaman === 0 ? $kosongBerturut + 1 : 0;
    $this->line("Halaman {$halaman}: ...");

    if (count($media) < 40 || $kosongBerturut >= 3) { break; }
    $halaman++;
    if ($sleep > 0 && $belum->isNotEmpty()) { usleep((int) ($sleep * 1000000)); }
}
```

- Kondisi loop berhenti kalau: target habis (`$belum->isNotEmpty()` false), atau halaman > 40,
  atau API mengembalikan `null` (gagal), atau array kosong, atau halaman berisi < 40 item
  (indikasi halaman terakhir; ambang 40 bukan 50 supaya 1 item yang difilter `isAdult` tidak
  memotong crawl), atau 3 halaman berturut tidak ada anime yang cocok.
- `unset($belum[$id])` penting: setelah satu target terisi, target itu tidak boleh dicocokkan
  lagi oleh kandidat lain di halaman berikutnya.
- `usleep((int) ($sleep * 1000000))` → 1 detik = 1.000.000 mikrodetik.
- `$kosongBerturut` di-reset ke 0 begitu ada halaman yang cocok.

### 1.6 Pass 2 — pencarian sisanya per 10 judul (baris 97–122)

```php
foreach ($belum->chunk(10) as $batch) {
    $judul = $batch->map(fn (Anime $a) => $a->judul)->values()->all();
    $kandidatBatch = $anilist->cariBanyak($judul);

    foreach (array_values($batch->all()) as $i => $anime) {
        $kandidat = $kandidatBatch[$i] ?? null;
        $pilih = $kandidat ? $this->pilihKandidat([$kandidat], $anime->judul, $anime->tahun, $anime->judul_alternatif) : null;

        if ($pilih === null) {
            $pilih = $this->pilihKandidat($anilist->cari($anime->judul) ?? [], $anime->judul, $anime->tahun, $anime->judul_alternatif);
        }

        if ($pilih === null) { $this->line("Tidak cocok: {$anime->judul}"); continue; }

        if ($this->isiMetadata($anime, $pilih)) { $berhasil++; }
    }

    if ($sleep > 0) { usleep((int) ($sleep * 1000000)); }
}
```

- `chunk(10)` → 10 judul per request `cariBanyak` (batas aman AniList GraphQL).
- `cariBanyak` mengembalikan array yang **index-nya sejajar** dengan `$judul`; karena itu
  iterasi `array_values($batch->all())` dengan index `$i` cocok dengan `$kandidatBatch[$i]`.
- Karena `cariBanyak` hanya mengambil kandidat teratas (1 hasil per alias), hasilnya cek dulu
  dengan `pilihKandidat`. Kalau tidak cocok, diulang dengan `cari()` yang mengembalikan 8 kandidat.
- Bedanya dengan Pass 1: di sini yang diteruskan ke `isiMetadata` adalah model `$anime` dari
  hasil `chunk` (query baru), bukan elemen `$belum` — tidak masalah karena `isiMetadata` hanya
  memanggil `$anime->save()`.

### 1.7 `cariIdCocok()` (baris 137–161)

```php
$malId = (int) ($kandidat['mal_id'] ?? 0);
if ($malId > 0 && isset($malMap[$malId])) {
    $id = $malMap[$malId];
    if (isset($belum[$id])) { return $id; }
}

foreach ($this->normalJudul([$kandidat['judul'] ?? '', $kandidat['judul_alternatif'] ?? '']) as $j) {
    foreach ($judulMap[$j] ?? [] as $id) {
        if (! isset($belum[$id])) { continue; }
        $anime = $belum[$id];
        $tahunKandidat = $kandidat['tahun'] ?? null;
        if ($anime->tahun === null || $tahunKandidat === null || (int) $anime->tahun === (int) $tahunKandidat) {
            return $id;
        }
    }
}
return null;
```

- Prioritas 1: `mal_id` yang sama dengan target yang masih belum selesai.
- Prioritas 2: judul/alternatif yang sama setelah dinormalisasi, lalu **tahun** dipakai sebagai
  penentu: cocok kalau salah satu tahun kosong, atau keduanya sama. Judul sama tapi tahun beda
  → dilewati (mis. remake vs versi lama).
- Mengembalikan `null` kalau tidak ada yang cocok (atau targetnya sudah tidak ada di `$belum`).

### 1.8 `pilihKandidat()` (baris 169–198)

```php
if ($kandidat === []) { return null; }

$target = $this->normalJudul([$judul, $judulAlt]);
$cocokJudul = [];
foreach ($kandidat as $item) {
    $nama = $this->normalJudul([$item['judul'] ?? '', $item['judul_alternatif'] ?? '']);
    if ($target !== [] && array_intersect($target, $nama) !== []) { $cocokJudul[] = $item; }
}
if ($cocokJudul === []) { return null; }

if ($tahun !== null) {
    foreach ($cocokJudul as $item) {
        if (isset($item['tahun']) && (int) $item['tahun'] === (int) $tahun) { return $item; }
    }
}

return $cocokJudul[0];
```

- Dipakai di Pass 2 untuk memilih dari daftar kandidat hasil `cari()`.
- `array_intersect` mencocokkan salah satu judul target dengan salah satu judul kandidat.
- Tahun dipakai untuk memilih di antara banyak kandidat berjudul sama; kalau tidak ada tahun
  yang cocok, ambil kandidat pertama (`$cocokJudul[0]`).
- Return `null` kalau tidak ada kandidat berjudul cocok → command skip ("Tidak cocok").

### 1.9 `normalJudul()` (baris 204–210)

```php
return array_values(array_filter(array_map(
    fn ($t) => mb_strtolower(trim((string) $t)),
    $daftar
), fn ($t) => $t !== ''));
```

- Menerima array (bisa berisi `null`) → lowercase + trim → buang yang kosong → reindex.
- Dipakai di semua perbandingan judul agar "Frieren", " frieren ", "FRIEREN" dianggap sama.

### 1.10 `isiMetadata()` (baris 217–245)

```php
$kolom = 0;

$malId = $kandidat['mal_id'] ?? null;
if (! $anime->mal_id && $malId) {
    $sudahDipakai = Anime::where('mal_id', $malId)->where('id', '!=', $anime->id)->exists();
    if (! $sudahDipakai) { $anime->mal_id = $malId; $kolom++; }
}

foreach (['tipe', 'status_tayang', 'musim', 'studio', 'trailer_youtube_id'] as $nama) {
    $nilai = $kandidat[$nama] ?? null;
    if (blank($anime->{$nama}) && $nilai !== null && $nilai !== '') {
        $anime->{$nama} = $nilai; $kolom++;
    }
}

if ($kolom > 0) { $anime->save(); return true; }
return false;
```

- `! $anime->mal_id` true untuk `null` maupun `0` → artinya kolom kosong.
- Cek `sudahDipakai`: `mal_id` harus unik secara logis; kalau baris lain sudah memilikinya,
  `mal_id` tidak diisi (menghindari duplikat id MAL walau DB tidak punya unique constraint).
- Loop 5 kolom: hanya diisi jika kolom asal `blank()` **dan** nilai kandidat ada (bukan null/'').
  Ini yang menjamin command tidak menimpa data lama.
- `$kolom > 0` → `save()` dan return `true` (dihitung `$berhasil`); kalau tidak ada yang berubah,
  tidak perlu menulis DB dan return `false`.

---

## 2. `app/Services/AniListService.php` (diubah)

Perubahan ada tiga method baru (`cariBanyak`, `halamanPopuler`) dan refactor HTTP
(`post`, `query`, `queryData`), plus retry 429.

### 2.1 Konstanta `FIELDS` (baris 25)

```php
private const FIELDS = 'idMal title { romaji english } seasonYear season format status averageScore episodes genres studios { nodes { name } } description coverImage { extraLarge large } trailer { id site }';
```

Sekumpulan field GraphQL yang diminta di semua query — satu sumber kebenaran, jadi hasilnya
selalu cukup untuk method `normalisasi()`.

### 2.2 `cariBanyak()` (baris 54–77)

```php
$judul = array_values($judul);
$bagian = []; $variabel = []; $definisi = [];

foreach ($judul as $i => $t) {
    $bagian[] = "a{$i}: Media(search: \$t{$i}, type: ANIME, isAdult: false) { " . self::FIELDS . ' }';
    $variabel["t{$i}"] = $t;
    $definisi[] = "\$t{$i}: String";
}

$query = 'query (' . implode(', ', $definisi) . ') { ' . implode(' ', $bagian) . ' }';
$data = $this->queryData($query, $variabel);

$hasil = [];
foreach ($judul as $i => $t) {
    $media = $data["a{$i}"] ?? null;
    $hasil[$i] = is_array($media) ? $this->normalisasi($media) : null;
}
return $hasil;
```

- AniList tidak punya pencarian multi-judul resmi, jadi dipakai **alias GraphQL**: satu field
  `a0`, `a1`, … masing-masing memanggil `Media(search: $t0)` dengan variabel `$t0`, `$t1`, …
  Hasilnya satu request berisi 10 pencarian (biaya 10 poin kuota, bukan 10 request).
- `queryData()` mengembalikan array `data` (bukan seluruh body) karena bentuk responsnya
  `{ "data": { "a0": {...}, "a1": {...} } }` tanpa `Page`.
- Hasil dikembalikan dalam array ber-index sama dengan input; judul tidak ditemukan → `null`
  di index tersebut. `normalisasi()` juga dipakai di sini, jadi bentuk datanya sama dengan `cari()`.

### 2.3 `halamanPopuler()` (baris 84–91)

```php
$sort = in_array($sort, ['POPULARITY_DESC', 'SCORE_DESC'], true) ? $sort : 'POPULARITY_DESC';
$query = 'query ($page: Int, $perPage: Int) { Page(page: $page, perPage: $perPage) { media(type: ANIME, isAdult: false, sort: ' . $sort . ') { ' . self::FIELDS . ' } } }';
$media = $this->query($query, ['page' => $page, 'perPage' => $limit]);
return $media === null ? null : $this->normalisasiBanyak($media);
```

- Query `Page` dengan `perPage` sampai 50 → 1 request = 1 poin kuota untuk 50 anime.
- Whitelist `$sort` mencegah nilai aneh masuk ke string query (walau nilainya dari kode internal).
- `null` kalau API gagal; array hasil normalisasi kalau sukses.

### 2.4 `post()` + `query()` + `queryData()` (baris 282–337)

```php
private function queryData(string $query, array $variables): array
{
    $json = $this->post($query, $variables, 15);
    return is_array($json['data'] ?? null) ? $json['data'] : [];
}

private function query(string $query, array $variables): ?array
{
    $json = $this->post($query, $variables);
    $media = $json['data']['Page']['media'] ?? null;
    return is_array($media) ? $media : null;
}
```

- `post()` mengembalikan **body JSON lengkap** (`['data' => ...]`), bukan langsung data,
  supaya bisa dipakai dua bentuk query (yang punya `Page.media` dan yang punya alias `a0/a1`).
- `queryData` memberi timeout 15 detik (query batch 10 judul bisa lebih lama), `query` memakai
  timeout default client (10 detik).

```php
private function post(string $query, array $variables, ?int $timeout = null): ?array
{
    for ($attempt = 0; $attempt < 2; $attempt++) {
        try {
            $opsi = ['json' => ['query' => $query, 'variables' => $variables], 'http_errors' => false];
            if ($timeout !== null) { $opsi['timeout'] = $timeout; }
            $res = $this->client->post('', $opsi);
        } catch (GuzzleException $e) {
            return null;
        }

        $status = $res->getStatusCode();
        if ($status === 429 && $attempt === 0) {
            $tunggu = (int) ($res->getHeaderLine('Retry-After') ?: 30);
            sleep(max(1, min(60, $tunggu)));
            continue;
        }

        if ($status !== 200) { return null; }

        $json = json_decode((string) $res->getBody(), true);
        return is_array($json) ? $json : null;
    }
    return null;
}
```

- `for ($attempt = 0; $attempt < 2; $attempt++)` → maksimal dua kali kirim.
- `http_errors => false` supaya status 429/500 tidak melempar exception Guzzle, melainkan
  dibaca manual lewat `getStatusCode()`.
- `catch (GuzzleException)` menangkap timeout/koneksi gagal → return `null` (pemanggil
  menganggapnya "API gagal").
- Jika status `429` dan ini percobaan pertama: ambil header `Retry-After` (fallback 30 dtk
  bila header kosong), jepit ke rentang 1–60 detik, `sleep`, lalu `continue` (coba lagi).
  Percobaan kedua yang masih 429 jatuh ke `status !== 200` → `null`.
- `json_decode(..., true)` → array asosiatif; kalau bukan array (JSON rusak) → `null`.

---

## 3. `app/Services/AnimeApiService.php` (diubah)

Fokus perubahan: dua method cache (`berjalan`, `cari`) sekarang memanggil helper baru
`ingat()` yang bisa menyimpan **kegagalan** secara singkat.

### 3.1 `berjalan()` (baris 30–33) & `cari()` (baris 40–49)

```php
public function berjalan(int $limit = 24): ?array
{
    return $this->ingat('api.berjalan.' . $limit, now()->addHours(6), fn () => $this->halamanBerjalan(1, $limit));
}

public function cari(string $kata): ?array
{
    $kata = trim($kata);

    return $this->ingat('api.cari.' . md5(mb_strtolower($kata)), now()->addMinutes(10), function () use ($kata) {
        $hasil = $this->jikan->cari($kata);

        return $hasil ?? ($this->bolehFallbackAnilist() ? $this->anilist->cari($kata) : null);
    });
}
```

- Sebelumnya keduanya memakai `Cache::remember(...)`, yang **tidak menyimpan `null`** sehingga
  kegagalan API berarti request berikutnya menembak API lagi (dan menunggu timeout lagi).
- `$hasil ?? ...` : hanya `null` (Jikan gagal total) yang memicu fallback; `[]` (Jikan sukses
  tapi kosong) tidak memicu AniList. Ini perilaku lama yang dipertahankan.
- TTL sukses sama seperti sebelumnya: 6 jam (berjalan) dan 10 menit (cari).

### 3.2 `ingat()` (baris 58–69)

```php
private function ingat(string $key, \DateTimeInterface $ttl, callable $ambil): ?array
{
    $tersimpan = Cache::get($key);
    if ($tersimpan !== null) {
        return $tersimpan === false ? null : $tersimpan;
    }

    $hasil = $ambil();
    Cache::put($key, $hasil ?? false, $hasil === null ? now()->addSeconds(60) : $ttl);

    return $hasil;
}
```

- `Cache::get($key)` mengembalikan `null` kalau key belum ada. Karena itu hasil gagal disimpan
  sebagai `false`, bukan `null`, agar bisa dibedakan:
  - tidak ada di cache → `null` → jalankan `$ambil()`;
  - ada tapi `false` → return `null` tanpa memanggil API;
  - ada dan array → return array.
- `Cache::put($key, $hasil ?? false, ...)`: `$hasil ?? false` mengubah `null` menjadi `false`.
- TTL: kalau `$hasil === null` → **60 detik** (negatif cache singkat); selain itu memakai `$ttl`
  yang diberikan pemanggil.

### 3.3 `detailTambahan()` (baris 108–175)

Tidak berubah logika besarnya, tapi bagian ini yang diverifikasi di C-3:

```php
$key = 'api.detail.v2.' . ($malId ?? 0) . '.' . ($totalEpisode ?? 0);
$tersimpan = Cache::get($key);
if (is_array($tersimpan)) { return $tersimpan; }
```

- Key cache memuat `malId` dan `totalEpisode` karena `totalEpisode` menentukan jumlah
  episode sintetis yang dibangkitkan.
- Jikan dipanggil lewat `halamanCepat` (timeout 4 detik):
  `anime/{malId}/characters` (ambil 6 karakter: nama, peran Main/Supporting, foto jpg/webp) dan
  kalau karakter berhasil → `anime/{malId}/episodes` (nomor dari `mal_id` item, judul, tanggal
  diformat `M j, Y`).
- Baris 155–161: jika `characters` dan `episodes` kosong dan `ANILIST_FALLBACK` aktif →
  `anilist->detail($malId)` mengisi keduanya.
- Baris 163–167: kalau episode masih kosong tapi `$totalEpisode` ada → buat `Episode 1..N`
  (maks 60).
- Baris 169–172: hasil disimpan; TTL 6 jam kalau ada data, 10 menit kalau kosong total.

---

## 4. `app/Http/Controllers/Api/AnimeApiController.php` (diubah)

Hanya method `index()`; menambah tiga filter setelah `q` dan `genre`.

```php
if ($tipe = trim((string) $request->query('tipe', ''))) {
    $query->where('tipe', $tipe);
}

if ($tahun = (int) $request->query('tahun', 0)) {
    $query->where('tahun', $tahun);
}

if ($statusTayang = trim((string) $request->query('status_tayang', ''))) {
    $query->where('status_tayang', $statusTayang);
}
```

- Pola `if ($var = ...)` : kalau parameter kosong/nol, filter tidak ditambahkan sama sekali.
- `tipe` dan `status_tayang` di-trim; `tahun` di-cast `int` dan `0` diabaikan.
- Filter ditambahkan **sebelum** `paginate($perPage)` (baris 40–44) sehingga SQL `WHERE`
  yang dijalankan sudah memuat semuanya; `withQueryString()` menjaga parameter filter tetap
  ada di link halaman berikutnya.
- `per_page` tetap dibatasi 1–100.

---

## 5. `config/services.php` & `.env.example` (diubah)

```php
'jikan' => [
    'url' => env('JIKAN_URL', 'https://api.jikan.moe/v4/'),
    'timeout' => (int) env('JIKAN_TIMEOUT', 5),
],
```

- Default timeout Jikan 10 → **5** detik; `.env.example` ikut diubah `JIKAN_TIMEOUT=5`.
- `(int)` memastikan nilainya integer (Guzzle butuh angka).
- `anilist_fallback` default `true` dan sudah terdokumentasi di `.env.example` (`ANILIST_FALLBACK=true`).

---

## 6. `database/migrations/2026_12_17_000022_add_indexes_for_catalog.php` (baru)

Migration anonymous class dengan `up()` dan `down()`.

### `up()` (baris 9–31)

```php
Schema::table('anime', function (Blueprint $table) {
    $table->index('skor');
    $table->index('tahun');
    $table->index('tipe');
    $table->index('status_tayang');
    $table->index('musim');
});

if (! Schema::hasIndex('user_anime', ['user_id', 'status'])) {
    Schema::table('user_anime', function (Blueprint $table) {
        $table->index(['user_id', 'status']);
    });
}

if (! Schema::hasIndex('ulasan', ['anime_id'])) {
    Schema::table('ulasan', function (Blueprint $table) {
        $table->index('anime_id');
    });
}
```

- Lima kolom `anime` diberi index tunggal karena sering dipakai `WHERE`/`ORDER BY` di filter katalog.
- Index komposit `(user_id, status)` di `user_anime` cocok dengan query "daftar milik user X
  dengan status Y" — kolom pertama `user_id` lalu `status`, urutan sesuai pola query.
- `Schema::hasIndex(...)` sebelum menambah: di MySQL, FK `anime_id` di tabel `ulasan` sudah
  membuat index otomatis; menambah lagi bisa error/duplikat. Pengecekan membuat migration aman
  di MySQL maupun SQLite.
- Nama index yang dibuat Laravel: `anime_skor_index`, `user_anime_user_id_status_index`,
  `ulasan_anime_id_index`, dst.

### `down()` (baris 33–54)

```php
Schema::table('anime', function (Blueprint $table) {
    $table->dropIndex(['skor']);
    ...
});

if (Schema::hasIndex('user_anime', 'user_anime_user_id_status_index')) {
    Schema::table('user_anime', function (Blueprint $table) {
        $table->dropIndex(['user_id', 'status']);
    });
}
```

- `dropIndex(['skor'])` memakai nama kolom (Laravel otomatis membentuk nama index).
- Dua index terakhir dicek dulu dengan `Schema::hasIndex` (nama string) karena bisa saja tidak
  ada (mis. di MySQL `ulasan_anime_id_index` memang tidak dibuat oleh migration ini, melainkan
  index FK yang namanya bisa lain) — supaya rollback tidak gagal.

---

## 7. `tests/Feature/PerkayaKatalogTest.php` (baru, 194 baris)

Test memakai `RefreshDatabase` (DB SQLite in-memory di-reset per test) dan mock `AniListService`.

### 7.1 `test_command_mengisi_metadata_kosong_dari_anilist` (baris 16–52)

- Membuat satu `Anime` hanya dengan `judul, tahun, skor` (kolom lain kosong).
- `$this->mock(AniListService::class)` lalu `shouldReceive('halamanPopuler')->with(1, 50, 'SCORE_DESC')->once()->andReturn([...])`.
- `shouldNotReceive('cariBanyak')` dan `shouldNotReceive('cari')` memastikan Pass 2 tidak dipanggil
  karena Pass 1 sudah menemukan target dan target habis.
- `$this->artisan('anime:perkaya', ['--limit' => 1, '--sleep' => 0])->assertExitCode(0)`.
- `$anime->refresh()` lalu `assertSame` untuk keenam kolom — membuktikan pemetaan kandidat → kolom benar.

### 7.2 `test_command_tidak_menimpa_data_yang_sudah_ada` (baris 54–84)

- Anime dibuat dengan `tipe => 'Movie'` dan `studio => 'Studio Lama'`.
- Kandidat AniList berisi `tipe => 'TV'`, `studio => 'Madhouse'`.
- Setelah command: `tipe` tetap `Movie`, `studio` tetap `Studio Lama`; kolom yang kosong
  (`mal_id`, `musim`) terisi. Ini menguji kondisi `blank($anime->{$nama})` di `isiMetadata()`.
- Perhatikan target tetap terpilih karena masih ada kolom kosong (`mal_id`, `status_tayang`,
  `musim`, `trailer`), lalu terisi sebagian.

### 7.3 `test_command_tidak_mengisi_mal_id_yang_sudah_dipakai_baris_lain` (baris 86–121)

- Baris pertama "Frieren Asli" sudah lengkap dan memiliki `mal_id = 52991` → tidak masuk target.
- Baris kedua "Frieren Kembar" semua metadata terisi kecuali `mal_id` → masuk target.
- Kandidat mengembalikan `mal_id = 52991` untuk "Frieren Kembar" → `isiMetadata` mengecek
  `Anime::where('mal_id', 52991)->where('id', '!=', ...)->exists()` → true → `mal_id` **tidak**
  diisi (`assertNull`), walau `tipe` diisi.
- Catatan: urutan pembuatan baris penting — kalau baris tanpa `mal_id` dibuat lebih dulu,
  target yang terpilih adalah baris yang salah (test ini sudah disusun agar owner `mal_id`
  tidak ikut target).

### 7.4 `test_command_memakai_pencarian_judul_bila_tidak_ada_di_halaman` (baris 123–169)

- `halamanPopuler` mengembalikan kandidat dengan judul lain → tidak cocok, `$belum` tidak kosong.
- Setelah loop Pass 1 selesai (1 halaman < 40 item → break), Pass 2 jalan:
  `cariBanyak` mengembalikan kandidat berjudul "Sousou no Frieren: Mahou" (tahun 2025) → tidak cocok
  dengan target "Frieren: Beyond Journey's End" 2023 → fallback `cari()` mengembalikan 2 kandidat,
  salah satunya punya `judul_alternatif` yang cocok dan tahun 2023 → `pilihKandidat` memilih itu.
- `assertSame` membuktikan `mal_id`, `tipe`, `studio` terisi dari kandidat kedua.
- `with("Frieren: Beyond Journey's End")` memastikan `cari()` dipanggil dengan judul asli.

### 7.5 `test_kegagalan_api_di_cache_singkat_sehingga_tidak_memanggil_ulang` (baris 171–181)

- `config(['services.anilist_fallback' => false])` → hanya Jikan yang dipakai.
- Mock `JikanService::cari` → `once()` → `null`.
- `$api->cari('Frieren')` dipanggil **dua kali**; Mockery `once()` akan gagal kalau Jikan
  dipanggil dua kali. Ini membuktikan `ingat()` menyimpan kegagalan 60 detik.

### 7.6 `test_kegagalan_berjalan_di_cache_singkat` (baris 183–193)

- Pola sama untuk `berjalan(24)`: mock `JikanService::halaman` → `once()` → `null`; `berjalan`
  dipanggil 2×, Jikan hanya sekali.

---

## 8. `tests/Feature/ApiTest.php` (diubah, +24 baris)

### 8.1 `test_api_anime_filter_tipe_dan_tahun` (baris 61–73)

```php
Anime::create(['judul' => 'Frieren', 'tipe' => 'TV', 'tahun' => 2023]);
Anime::create(['judul' => 'Suzume', 'tipe' => 'Movie', 'tahun' => 2023]);
Anime::create(['judul' => 'Naruto', 'tipe' => 'TV', 'tahun' => 2002]);

$this->getJson('/api/anime?tipe=TV&tahun=2023')
    ->assertOk()
    ->assertJsonFragment(['judul' => 'Frieren'])
    ->assertJsonMissing(['judul' => 'Suzume'])
    ->assertJsonMissing(['judul' => 'Naruto']);
```

- Tiga data dibuat untuk menguji kombinasi dua filter: hanya Frieren yang memenuhi
  `tipe=TV` **dan** `tahun=2023`. Suzume (Movie) tersaring oleh `tipe`, Naruto (2002) oleh `tahun`.

### 8.2 `test_api_anime_filter_status_tayang` (baris 75–84)

- Dua data: Finished (Frieren) vs Airing (One Piece); request `?status_tayang=Airing` →
  hanya One Piece yang muncul (`assertJsonFragment`), Frieren tidak (`assertJsonMissing`).

---

## 9. Ringkasan relasi antar-file

| Simbol | Dipanggil oleh | Memanggil |
|---|---|---|
| `PerkayaAnimeKatalog::handle` | artisan `anime:perkaya` | `AniListService::halamanPopuler`, `cariBanyak`, `cari` |
| `AniListService::cariBanyak` | `PerkayaAnimeKatalog` (Pass 2) | `queryData` → `post`, `normalisasi` |
| `AniListService::halamanPopuler` | `PerkayaAnimeKatalog` (Pass 1) | `query` → `post`, `normalisasiBanyak` |
| `AniListService::post` | `query`, `queryData` | Guzzle client (`base_uri` dari `services.anilist.url`) |
| `AnimeApiService::berjalan/cari` | controller beranda/katalog/cari | `ingat` → `Cache`, `halamanBerjalan`/`jikan->cari`/`anilist->cari` |
| `AnimeApiService::detailTambahan` | controller detail | `jikan->halamanCepat`, `anilist->detail`, `Cache` |
| `AnimeApiController::index` | route `GET /api/anime` | Eloquent `where` + `paginate`, `AnimeResource` |
| Migration index | `php artisan migrate` | `Schema` builder (`index`, `hasIndex`, `dropIndex`) |
| `PerkayaKatalogTest` | `php artisan test` | `artisan('anime:perkaya')`, mock `AniListService`/`JikanService` |
| `ApiTest` (test baru) | `php artisan test` | `getJson('/api/anime?...')` |

---

## 10. Ambang & angka penting di kode

| Nilai | Lokasi | Alasan |
|---|---|---|
| `--limit=50` | `PerkayaAnimeKatalog` baris 12 | default kecil untuk uji coba; dijalankan dengan 1000-an saat produksi data |
| `--sleep=1` | baris 13 | kuota AniList 30 poin/menit |
| `perPage 50` | baris 61 | maksimum `Page` AniList; 1 poin kuota |
| batas `$halaman <= 40` | baris 60 | pengaman loop maksimal (40 × 50 = 2.000 anime) |
| ambang `< 40` item | baris 85 | halaman terakhir; toleransi item yang difilter `isAdult` |
| `3` halaman tanpa cocok | baris 85 | berhenti lebih awal bila kandidat tidak relevan lagi |
| `chunk(10)` | baris 97 | batas alias per query GraphQL `cariBanyak` |
| `Retry-After` fallback 30 dtk, klamp 1–60 | `AniListService` baris 322–323 | 429 dari AniList biasanya ~30 dtk |
| timeout batch 15 dtk | `AniListService` baris 284 | query 10 alias lebih berat dari query biasa |
| timeout AniList detail 4 dtk | `queryMedia` baris 262 | halaman detail harus cepat terasa |
| timeout Jikan default 5 dtk | `config/services.php` baris 24 | batasi tunggu; fallback AniList menangani |
| `halamanCepat` 4 dtk | `JikanService` baris 73 | data pelengkap detail |
| cache gagal 60 dtk | `AnimeApiService::ingat` baris 66 | negatif cache singkat |
| cache sukses detail 6 jam / gagal 10 menit | `detailTambahan` baris 172 | sesuai pola lama |
| maks 6 karakter | `detailTambahan` baris 123 | tampilan detail (6 avatar) |
| maks 60 episode sintetis | `detailTambahan` baris 164 | batas wajar daftar episode |
