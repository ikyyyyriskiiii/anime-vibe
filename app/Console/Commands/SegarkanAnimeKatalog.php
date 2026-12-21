<?php

namespace App\Console\Commands;

use App\Models\Anime;
use App\Services\AniListService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SegarkanAnimeKatalog extends Command
{
    protected $signature = 'anime:segarkan
        {--sleep=2 : Jeda (detik) antar request; AniList membatasi 30 request/menit}
        {--tahun-dari= : Tahun awal penelusuran (default: semua)}
        {--tahun-sampai= : Tahun akhir penelusuran (default: semua)}
        {--max-request=0 : Batasi jumlah request API (0 = tanpa batas)}
        {--dry-run : Hitung perubahan tanpa menyimpan}';

    protected $description = 'Segarkan seluruh data anime dari katalog AniList (isi mal_id + metadata)';

    public function handle(AniListService $anilist): int
    {
        $sleep = max(0.0, (float) $this->option('sleep'));
        $maxRequest = max(0, (int) $this->option('max-request'));
        $kering = (bool) $this->option('dry-run');

        $anime = Anime::query()->get(['id', 'mal_id', 'judul', 'judul_alternatif', 'tahun']);
        if ($anime->isEmpty()) {
            $this->info('Tabel anime kosong.');

            return self::SUCCESS;
        }

        // Index ringan (id + judul + tahun) agar 14k baris muat di memory_limit 128M.
        $byMal = [];
        $byJudul = [];
        foreach ($anime as $row) {
            $ringkas = ['id' => $row->id, 'tahun' => $row->tahun, 'mal_id' => $row->mal_id];
            if ($row->mal_id) {
                $byMal[(int) $row->mal_id] = $ringkas;
            }
            foreach ([$row->judul, $row->judul_alternatif] as $t) {
                $kunci = $this->normal((string) $t);
                if ($kunci !== '') {
                    $byJudul[$kunci][] = $ringkas;
                }
            }
        }
        unset($anime);

        $dari = $this->angkaOpsi('tahun-dari');
        $sampai = $this->angkaOpsi('tahun-sampai');
        if ($dari === null) {
            $dari = max(1900, (int) (Anime::min('tahun') ?: 1940) - 1);
        }
        if ($sampai === null) {
            $sampai = (int) date('Y') + 1;
        }

        $this->info('Menelusuri katalog AniList tahun '.$dari.'–'.$sampai.'...');

        $diperbarui = 0;
        $sudah = [];
        $request = 0;
        $gagal = 0;
        $henti = false;

        for ($tahun = $dari; $tahun <= $sampai && ! $henti; $tahun++) {
            for ($page = 1; $page <= 200; $page++) {
                if ($maxRequest > 0 && $request >= $maxRequest) {
                    $henti = true;
                    break;
                }

                $media = $anilist->halamanTahun($tahun, $page);
                $request++;

                if ($media === null) {
                    $gagal++;
                    $this->warn("Gagal mengambil tahun {$tahun} halaman {$page}, lanjut.");
                    break;
                }
                if ($media === []) {
                    break;
                }

                foreach ($media as $item) {
                    $target = $this->cocokkan($item, $byMal, $byJudul);
                    if ($target === null || isset($sudah[$target['id']])) {
                        continue;
                    }

                    $sudah[$target['id']] = true;

                    if ($this->terapkan($target, $item, $kering)) {
                        $diperbarui++;
                    }
                }

                if ($sleep > 0) {
                    usleep((int) ($sleep * 1000000));
                }
            }

            $this->line("{$tahun}: ".count($sudah)." anime tersentuh, {$diperbarui} diperbarui, {$request} request.");
        }

        if (! $kering) {
            Cache::forget('anime.genres');
        }

        $sisa = Anime::where(fn ($q) => $q->whereNull('mal_id')->orWhere('mal_id', 0))->count();

        $this->info("Selesai: {$diperbarui} anime diperbarui, {$request} request, {$gagal} gagal.");
        if ($sisa > 0) {
            $this->warn("{$sisa} anime masih tanpa mal_id (tidak ditemukan di katalog AniList).");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function angkaOpsi(string $nama): ?int
    {
        $nilai = $this->option($nama);

        return $nilai === null || $nilai === '' ? null : (int) $nilai;
    }

    /**
     * Cari baris lokal untuk satu item AniList: mal_id dulu, lalu judul (harus unik / tahun sama).
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, array{id: int, tahun: mixed, mal_id: mixed}>  $byMal
     * @param  array<string, array<int, array{id: int, tahun: mixed, mal_id: mixed}>>  $byJudul
     * @return array{id: int, tahun: mixed, mal_id: mixed}|null
     */
    private function cocokkan(array $item, array $byMal, array $byJudul): ?array
    {
        $malId = (int) ($item['mal_id'] ?? 0);
        if ($malId > 0 && isset($byMal[$malId])) {
            return $byMal[$malId];
        }

        $kandidat = [];
        foreach ([$item['judul'] ?? '', $item['judul_alternatif'] ?? ''] as $t) {
            foreach ($byJudul[$this->normal((string) $t)] ?? [] as $row) {
                $kandidat[$row['id']] = $row;
            }
        }

        if ($kandidat === []) {
            return null;
        }

        // Tahun berbeda = judul kembar (mis. remake), jangan dianggap cocok.
        $tahun = $item['tahun'] ?? null;
        if ($tahun !== null) {
            $kandidat = array_filter($kandidat, fn (array $row) => $row['tahun'] === null || (int) $row['tahun'] === (int) $tahun);
        }

        return count($kandidat) === 1 ? reset($kandidat) : null;
    }

    private function normal(string $teks): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($teks)));
    }

    /**
     * Timpa kolom yang ada nilainya di API; judul dan poster upload lokal dibiarkan.
     *
     * @param  array{id: int, tahun: mixed, mal_id: mixed}  $target
     * @param  array<string, mixed>  $data
     */
    private function terapkan(array $target, array $data, bool $kering): bool
    {
        $anime = Anime::find($target['id']);
        if ($anime === null) {
            return false;
        }

        if (blank($anime->mal_id) && ! empty($data['mal_id'])) {
            $dipakai = Anime::where('mal_id', (int) $data['mal_id'])->where('id', '!=', $anime->id)->exists();
            if (! $dipakai) {
                $anime->mal_id = (int) $data['mal_id'];
            }
        }

        foreach (['tahun', 'tipe', 'status_tayang', 'musim', 'studio', 'genre', 'skor', 'episode', 'sinopsis', 'trailer_youtube_id'] as $nama) {
            $nilai = $data[$nama] ?? null;
            if ($nilai === null || $nilai === '') {
                continue;
            }
            $anime->{$nama} = $nilai;
        }

        if (blank($anime->judul_alternatif) && ! empty($data['judul_alternatif'])) {
            $anime->judul_alternatif = $data['judul_alternatif'];
        }

        // Poster hasil upload admin (path lokal) tidak boleh ditimpa URL API.
        $poster = $data['poster_url'] ?? null;
        if ($poster && (blank($anime->poster_url) || str_starts_with((string) $anime->poster_url, 'http'))) {
            $anime->poster_url = $poster;
        }

        if (! $anime->isDirty()) {
            return false;
        }

        if (! $kering) {
            $anime->save();
        }

        return true;
    }
}
