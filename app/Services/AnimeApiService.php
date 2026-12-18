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

    /** Apakah AniList boleh dipakai sebagai cadangan saat Jikan gagal. */
    private function bolehFallbackAnilist(): bool
    {
        return (bool) config('services.anilist_fallback', true);
    }

    /**
     * Anime musim berjalan dengan cache 6 jam (dipakai beranda dan katalog).
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function berjalan(int $limit = 24): ?array
    {
        return $this->ingat('api.berjalan.' . $limit, now()->addHours(6), fn () => $this->halamanBerjalan(1, $limit));
    }

    /**
     * Cari anime. null = kedua API gagal dihubungi, [] = tidak ditemukan.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function cari(string $kata): ?array
    {
        $kata = trim($kata);

        return $this->ingat('api.cari.' . md5(mb_strtolower($kata)), now()->addMinutes(10), function () use ($kata) {
            $hasil = $this->jikan->cari($kata);

            return $hasil ?? ($this->bolehFallbackAnilist() ? $this->anilist->cari($kata) : null);
        });
    }

    /**
     * Cache hasil sukses sesuai TTL; hasil null (API gagal) di-cache singkat 60 detik
     * supaya request berikutnya tidak menunggu timeout lagi.
     *
     * @param  callable(): (array<int, array<string, mixed>>|null)  $ambil
     * @return array<int, array<string, mixed>>|null
     */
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

        return $this->bolehFallbackAnilist() ? $this->anilist->halamanBerjalan($page, $limit) : null;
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

        return $this->bolehFallbackAnilist() ? $this->anilist->halamanMusim($tahun, $musim, $page, $limit) : null;
    }

    /**
     * Data pelengkap halaman detail (karakter + daftar episode), di-cache 6 jam.
     * Jikan dulu; bila gagal, cadangan AniList; bila jikan AniList juga gagal,
     * episode dibangkitkan dari total episode di database.
     *
     * @return array{characters: array<int, array{nama: string, peran: string}>, episodes: array<int, array{nomor: int, judul: string, tanggal: string|null}>}
     */
    public function detailTambahan(?int $malId, ?int $totalEpisode): array
    {
        $key = 'api.detail.v2.' . ($malId ?? 0) . '.' . ($totalEpisode ?? 0);

        $tersimpan = Cache::get($key);
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $characters = [];
        $episodes = [];

            if ($malId) {
                $karakter = $this->jikan->halamanCepat("anime/{$malId}/characters");
                if (is_array($karakter)) {
                    foreach (array_slice($karakter, 0, 6) as $k) {
                        $nama = trim((string) ($k['character']['name'] ?? ''));
                        if ($nama === '') {
                            continue;
                        }
                        $characters[] = [
                            'nama' => $nama,
                            'peran' => ($k['role'] ?? '') === 'Main' ? 'Main' : 'Supporting',
                            'foto' => $k['character']['images']['jpg']['image_url']
                                ?? $k['character']['images']['webp']['image_url']
                                ?? null,
                        ];
                    }

                    $daftarEp = $this->jikan->halamanCepat("anime/{$malId}/episodes", ['page' => 1]);
                    if (is_array($daftarEp)) {
                        foreach ($daftarEp as $ep) {
                            $nomor = (int) ($ep['mal_id'] ?? 0);
                            if ($nomor <= 0) {
                                continue;
                            }
                            $tanggal = $ep['aired'] ?? null;
                            $episodes[] = [
                                'nomor' => $nomor,
                                'judul' => trim((string) ($ep['title'] ?? '')) ?: 'Episode ' . $nomor,
                                'tanggal' => $tanggal ? date('M j, Y', strtotime((string) $tanggal)) : null,
                            ];
                        }
                    }
                }
            }

            if ($characters === [] && $episodes === [] && $malId && $this->bolehFallbackAnilist()) {
                $al = $this->anilist->detail($malId);
                if ($al !== null) {
                    $characters = $al['characters'];
                    $episodes = $al['episodes'];
                }
            }

            if ($episodes === [] && $totalEpisode) {
                for ($i = 1; $i <= min($totalEpisode, 60); $i++) {
                    $episodes[] = ['nomor' => $i, 'judul' => 'Episode ' . $i, 'tanggal' => null];
                }
            }

        $hasil = ['characters' => $characters, 'episodes' => $episodes];
        $gagalLengkap = $characters === [] && $episodes === [];

        Cache::put($key, $hasil, $gagalLengkap ? now()->addMinutes(10) : now()->addHours(6));

        return $hasil;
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
