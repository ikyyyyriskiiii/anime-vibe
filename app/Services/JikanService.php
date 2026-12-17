<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

class JikanService
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => config('services.jikan.url'),
            'timeout' => config('services.jikan.timeout', 10),
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Cari anime di Jikan. null = API gagal dihubungi, [] = tidak ditemukan.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function cari(string $kata): ?array
    {
        $kata = trim($kata);

        return Cache::remember('jikan.cari.' . md5(mb_strtolower($kata)), 600, function () use ($kata) {
            $json = $this->get('anime', ['q' => $kata, 'limit' => 8, 'sfw' => 'true']);
            if ($json === null) {
                return null;
            }

            $hasil = [];
            foreach ($json['data'] ?? [] as $m) {
                $row = $this->normalisasi($m);
                if ($row !== null) {
                    $hasil[] = $row;
                }
            }

            return $hasil;
        });
    }

    /**
     * Ambil satu halaman endpoint Jikan (mis. seasons/now atau seasons/2024/winter).
     *
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>|null
     */
    public function halaman(string $path, array $query = [], int $attempts = 4): ?array
    {
        $json = $this->get($path, $query, $attempts);
        if ($json === null) {
            return null;
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Ambil satu halaman endpoint Jikan dengan timeout pendek (untuk data pelengkap detail).
     *
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanCepat(string $path, array $query = []): ?array
    {
        $json = $this->get($path, $query, 1, 4);
        if ($json === null) {
            return null;
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Ubah satu item Jikan menjadi data siap simpan ke tabel anime.
     *
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>|null
     */
    public function normalisasi(array $m): ?array
    {
        $malId = (int) ($m['mal_id'] ?? 0);
        if ($malId <= 0) {
            return null;
        }

        $judul = trim((string) ($m['title'] ?? ''));
        if ($judul === '') {
            $judul = trim((string) ($m['title_english'] ?? ''));
        }
        if ($judul === '') {
            return null;
        }

        $english = trim((string) ($m['title_english'] ?? ''));
        $tahun = $m['year'] ?? ($m['aired']['prop']['from']['year'] ?? null);
        $sinopsis = trim((string) ($m['synopsis'] ?? ''));

        $genre = [];
        foreach ($m['genres'] ?? [] as $g) {
            $nama = trim((string) ($g['name'] ?? ''));
            if ($nama === '') {
                continue;
            }
            if (in_array(strtolower($nama), ['hentai', 'ecchi'], true)) {
                return null;
            }
            $genre[] = $nama;
        }

        $poster = $m['images']['jpg']['large_image_url']
            ?? $m['images']['jpg']['image_url']
            ?? $m['images']['webp']['large_image_url']
            ?? null;

        $studio = null;
        foreach ($m['studios'] ?? [] as $s) {
            $namaStudio = trim((string) ($s['name'] ?? ''));
            if ($namaStudio !== '') {
                $studio = mb_substr($namaStudio, 0, 120, 'UTF-8');
                break;
            }
        }

        $statusTayang = match ((string) ($m['status'] ?? '')) {
            'Currently Airing' => 'Airing',
            'Finished Airing' => 'Finished',
            'Not yet aired' => 'Upcoming',
            default => null,
        };

        return [
            'mal_id' => $malId,
            'judul' => mb_substr($judul, 0, 200, 'UTF-8'),
            'judul_alternatif' => $english !== '' ? mb_substr($english, 0, 200, 'UTF-8') : null,
            'tahun' => $tahun ? (int) $tahun : null,
            'tipe' => isset($m['type']) ? mb_substr((string) $m['type'], 0, 20, 'UTF-8') : null,
            'status_tayang' => $statusTayang,
            'musim' => isset($m['season']) ? mb_strtolower((string) $m['season'], 'UTF-8') : null,
            'studio' => $studio,
            'skor' => isset($m['score']) ? round((float) $m['score'], 2) : null,
            'episode' => isset($m['episodes']) ? (int) $m['episodes'] : null,
            'genre' => $genre !== [] ? mb_substr(implode(', ', $genre), 0, 200, 'UTF-8') : null,
            'sinopsis' => $sinopsis !== '' ? mb_substr($sinopsis, 0, 65000, 'UTF-8') : null,
            'poster_url' => $poster,
            'trailer_youtube_id' => $m['trailer']['youtube_id'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    private function get(string $path, array $query = [], int $attempts = 3, ?int $timeout = null): ?array
    {
        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            try {
                $opsi = ['query' => $query, 'http_errors' => false];
                if ($timeout !== null) {
                    $opsi['timeout'] = $timeout;
                }
                $res = $this->client->get($path, $opsi);
            } catch (GuzzleException $e) {
                return null;
            }

            $status = $res->getStatusCode();
            if ($status === 429) {
                usleep(1000000);
                continue;
            }
            if ($status !== 200) {
                return null;
            }

            $json = json_decode((string) $res->getBody(), true);

            return is_array($json) ? $json : null;
        }

        return null;
    }
}
