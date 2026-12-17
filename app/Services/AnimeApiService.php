<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Sumber data anime: Jikan (utama) dengan cadangan otomatis AniList
 * saat Jikan gagal dihubungi.
 */
class AnimeApiService
{
    public function __construct(
        private JikanService $jikan,
        private AniListService $anilist,
    ) {
    }

    /**
     * Anime musim berjalan dengan cache 6 jam (dipakai beranda dan katalog).
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function berjalan(int $limit = 24): ?array
    {
        return Cache::remember('api.berjalan.' . $limit, now()->addHours(6), fn () => $this->halamanBerjalan(1, $limit));
    }

    /**
     * Cari anime. null = kedua API gagal dihubungi, [] = tidak ditemukan.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function cari(string $kata): ?array
    {
        $kata = trim($kata);

        return Cache::remember('api.cari.' . md5(mb_strtolower($kata)), now()->addMinutes(10), function () use ($kata) {
            $hasil = $this->jikan->cari($kata);

            return $hasil ?? $this->anilist->cari($kata);
        });
    }

    /**
     * Anime musim berjalan (sudah dinormalisasi).
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanBerjalan(int $page, int $limit = 25): ?array
    {
        $media = $this->jikan->halaman('seasons/now', ['page' => $page, 'limit' => $limit]);
        if ($media !== null) {
            return $this->normalisasiJikan($media);
        }

        return $this->anilist->halamanBerjalan($page, $limit);
    }

    /**
     * Anime per musim (sudah dinormalisasi). Musim: winter/spring/summer/fall.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanMusim(int $tahun, string $musim, int $page, int $limit = 25): ?array
    {
        $media = $this->jikan->halaman("seasons/{$tahun}/{$musim}", ['page' => $page, 'limit' => $limit]);
        if ($media !== null) {
            return $this->normalisasiJikan($media);
        }

        return $this->anilist->halamanMusim($tahun, $musim, $page, $limit);
    }

    /**
     * @param  array<int, array<string, mixed>>  $media
     * @return array<int, array<string, mixed>>
     */
    private function normalisasiJikan(array $media): array
    {
        $hasil = [];
        foreach ($media as $m) {
            $row = $this->jikan->normalisasi($m);
            if ($row !== null) {
                $hasil[] = $row;
            }
        }

        return $hasil;
    }
}
