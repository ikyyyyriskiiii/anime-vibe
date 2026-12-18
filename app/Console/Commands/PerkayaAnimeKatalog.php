<?php

namespace App\Console\Commands;

use App\Models\Anime;
use App\Services\AniListService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class PerkayaAnimeKatalog extends Command
{
    protected $signature = 'anime:perkaya
        {--limit=50 : Jumlah anime yang diproses}
        {--sleep=1 : Jeda (detik) antar request ke AniList}';

    protected $description = 'Isi metadata anime yang kosong (mal_id, tipe, status_tayang, musim, studio, trailer_youtube_id) lewat AniList';

    public function handle(AniListService $anilist): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $sleep = max(0, (float) $this->option('sleep'));
        $berhasil = 0;
        $diisi = 0;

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

        if ($belum->isEmpty()) {
            $this->info('Semua baris sudah lengkap.');

            return self::SUCCESS;
        }

        // Pass 1: crawl daftar AniList urut skor (50 anime per 1 poin kuota).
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

        $halaman = 1;
        $kosongBerturut = 0;
        while ($belum->isNotEmpty() && $halaman <= 40) {
            $media = $anilist->halamanPopuler($halaman, 50, 'SCORE_DESC');
            if ($media === null) {
                $this->warn("Gagal mengambil halaman {$halaman} AniList, lanjut ke pencarian.");
                break;
            }
            if ($media === []) {
                break;
            }

            $cocokHalaman = 0;
            foreach ($media as $kandidat) {
                $id = $this->cariIdCocok($kandidat, $belum, $malMap, $judulMap);
                if ($id !== null) {
                    if ($this->isiMetadata($belum[$id], $kandidat)) {
                        $berhasil++;
                    }
                    unset($belum[$id]);
                    $cocokHalaman++;
                }
            }

            $kosongBerturut = $cocokHalaman === 0 ? $kosongBerturut + 1 : 0;
            $this->line("Halaman {$halaman}: ".count($media)." anime, cocok {$cocokHalaman}, sisa target ".$belum->count());

            if (count($media) < 40 || $kosongBerturut >= 3) {
                break;
            }

            $halaman++;

            if ($sleep > 0 && $belum->isNotEmpty()) {
                usleep((int) ($sleep * 1000000));
            }
        }

        // Pass 2: sisanya cari per 10 judul (fallback bila tidak muncul di halaman skor).
        foreach ($belum->chunk(10) as $batch) {
            $judul = $batch->map(fn (Anime $a) => $a->judul)->values()->all();
            $kandidatBatch = $anilist->cariBanyak($judul);

            foreach (array_values($batch->all()) as $i => $anime) {
                $kandidat = $kandidatBatch[$i] ?? null;
                $pilih = $kandidat ? $this->pilihKandidat([$kandidat], $anime->judul, $anime->tahun, $anime->judul_alternatif) : null;

                if ($pilih === null) {
                    $pilih = $this->pilihKandidat($anilist->cari($anime->judul) ?? [], $anime->judul, $anime->tahun, $anime->judul_alternatif);
                }

                if ($pilih === null) {
                    $this->line("Tidak cocok: {$anime->judul}");

                    continue;
                }

                if ($this->isiMetadata($anime, $pilih)) {
                    $berhasil++;
                }
            }

            if ($sleep > 0) {
                usleep((int) ($sleep * 1000000));
            }
        }

        $this->info("Selesai: {$berhasil} dari {$limit} anime diperbarui.");

        return self::SUCCESS;
    }

    /**
     * Cocokkan satu anime AniList ke target yang belum selesai (by mal_id atau judul + tahun).
     *
     * @param  array<string, mixed>  $kandidat
     * @param  Collection<int, Anime>  $belum
     * @param  array<int, int>  $malMap
     * @param  array<string, array<int, int>>  $judulMap
     */
    private function cariIdCocok(array $kandidat, $belum, array $malMap, array $judulMap): ?int
    {
        $malId = (int) ($kandidat['mal_id'] ?? 0);
        if ($malId > 0 && isset($malMap[$malId])) {
            $id = $malMap[$malId];
            if (isset($belum[$id])) {
                return $id;
            }
        }

        foreach ($this->normalJudul([$kandidat['judul'] ?? '', $kandidat['judul_alternatif'] ?? '']) as $j) {
            foreach ($judulMap[$j] ?? [] as $id) {
                if (! isset($belum[$id])) {
                    continue;
                }
                $anime = $belum[$id];
                $tahunKandidat = $kandidat['tahun'] ?? null;
                if ($anime->tahun === null || $tahunKandidat === null || (int) $anime->tahun === (int) $tahunKandidat) {
                    return $id;
                }
            }
        }

        return null;
    }

    /**
     * Pilih kandidat yang judulnya cocok; tahun dipakai sebagai penentu bila ada beberapa.
     *
     * @param  array<int, array<string, mixed>>  $kandidat
     * @return array<string, mixed>|null
     */
    private function pilihKandidat(array $kandidat, string $judul, ?int $tahun, ?string $judulAlt = null): ?array
    {
        if ($kandidat === []) {
            return null;
        }

        $target = $this->normalJudul([$judul, $judulAlt]);

        $cocokJudul = [];
        foreach ($kandidat as $item) {
            $nama = $this->normalJudul([$item['judul'] ?? '', $item['judul_alternatif'] ?? '']);
            if ($target !== [] && array_intersect($target, $nama) !== []) {
                $cocokJudul[] = $item;
            }
        }

        if ($cocokJudul === []) {
            return null;
        }

        if ($tahun !== null) {
            foreach ($cocokJudul as $item) {
                if (isset($item['tahun']) && (int) $item['tahun'] === (int) $tahun) {
                    return $item;
                }
            }
        }

        return $cocokJudul[0];
    }

    /**
     * @param  array<int, string|null>  $daftar
     * @return array<int, string>
     */
    private function normalJudul(array $daftar): array
    {
        return array_values(array_filter(array_map(
            fn ($t) => mb_strtolower(trim((string) $t)),
            $daftar
        ), fn ($t) => $t !== ''));
    }

    /**
     * Isi hanya kolom yang masih kosong; data yang sudah ada tidak ditimpa.
     *
     * @param  array<string, mixed>  $kandidat
     */
    private function isiMetadata(Anime $anime, array $kandidat): bool
    {
        $kolom = 0;

        $malId = $kandidat['mal_id'] ?? null;
        if (! $anime->mal_id && $malId) {
            $sudahDipakai = Anime::where('mal_id', $malId)->where('id', '!=', $anime->id)->exists();
            if (! $sudahDipakai) {
                $anime->mal_id = $malId;
                $kolom++;
            }
        }

        foreach (['tipe', 'status_tayang', 'musim', 'studio', 'trailer_youtube_id'] as $nama) {
            $nilai = $kandidat[$nama] ?? null;
            if (blank($anime->{$nama}) && $nilai !== null && $nilai !== '') {
                $anime->{$nama} = $nilai;
                $kolom++;
            }
        }

        if ($kolom > 0) {
            $anime->save();

            return true;
        }

        return false;
    }
}
