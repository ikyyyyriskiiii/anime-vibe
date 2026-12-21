<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

class AniListService
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => config('services.anilist.url'),
            'timeout' => config('services.anilist.timeout', 10),
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    private const FIELDS = 'idMal title { romaji english } seasonYear season format status averageScore episodes genres studios { nodes { name } } description coverImage { extraLarge large } trailer { id site }';

    /**
     * Cari anime di AniList. null = API gagal dihubungi, [] = tidak ditemukan.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function cari(string $kata): ?array
    {
        $kata = trim($kata);

        return Cache::remember('anilist.cari.'.md5(mb_strtolower($kata)), 600, function () use ($kata) {
            $query = 'query ($search: String) { Page(page: 1, perPage: 8) { media(search: $search, type: ANIME, isAdult: false, sort: SEARCH_MATCH) { '.self::FIELDS.' } } }';
            $media = $this->query($query, ['search' => $kata]);
            if ($media === null) {
                return null;
            }

            return $this->normalisasiBanyak($media);
        });
    }

    /**
     * Cari banyak judul sekaligus dalam satu request (maks 10 judul per request).
     * Hasil: array dengan index sama seperti $judul; null bila judul tidak ditemukan.
     *
     * @param  array<int, string>  $judul
     * @return array<int, array<string, mixed>|null>
     */
    public function cariBanyak(array $judul): array
    {
        $judul = array_values($judul);
        $bagian = [];
        $variabel = [];
        $definisi = [];

        foreach ($judul as $i => $t) {
            $bagian[] = "a{$i}: Media(search: \$t{$i}, type: ANIME, isAdult: false) { ".self::FIELDS.' }';
            $variabel["t{$i}"] = $t;
            $definisi[] = "\$t{$i}: String";
        }

        $query = 'query ('.implode(', ', $definisi).') { '.implode(' ', $bagian).' }';
        $data = $this->queryData($query, $variabel);

        $hasil = [];
        foreach ($judul as $i => $t) {
            $media = $data["a{$i}"] ?? null;
            $hasil[$i] = is_array($media) ? $this->normalisasi($media) : null;
        }

        return $hasil;
    }

    /**
     * Anime per tahun rilis (50 per halaman), untuk menelusuri seluruh katalog AniList.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanTahun(int $tahun, int $page, int $limit = 50): ?array
    {
        $query = 'query ($tahun: Int, $page: Int, $perPage: Int) { Page(page: $page, perPage: $perPage) { media(type: ANIME, isAdult: false, seasonYear: $tahun, sort: ID) { '.self::FIELDS.' } } }';
        $media = $this->query($query, ['tahun' => $tahun, 'page' => $page, 'perPage' => $limit]);

        return $media === null ? null : $this->normalisasiBanyak($media);
    }

    /**
     * Anime populer per halaman (maks 50). 1 request = 1 poin kuota AniList.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanPopuler(int $page, int $limit = 50, string $sort = 'POPULARITY_DESC'): ?array
    {
        $sort = in_array($sort, ['POPULARITY_DESC', 'SCORE_DESC'], true) ? $sort : 'POPULARITY_DESC';
        $query = 'query ($page: Int, $perPage: Int) { Page(page: $page, perPage: $perPage) { media(type: ANIME, isAdult: false, sort: '.$sort.') { '.self::FIELDS.' } } }';
        $media = $this->query($query, ['page' => $page, 'perPage' => $limit]);

        return $media === null ? null : $this->normalisasiBanyak($media);
    }

    /**
     * Anime yang sedang tayang (untuk sinkronisasi cadangan).
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanBerjalan(int $page, int $limit = 25): ?array
    {
        $query = 'query ($page: Int, $perPage: Int) { Page(page: $page, perPage: $perPage) { media(type: ANIME, status: RELEASING, isAdult: false, sort: POPULARITY_DESC) { '.self::FIELDS.' } } }';
        $media = $this->query($query, ['page' => $page, 'perPage' => $limit]);

        return $media === null ? null : $this->normalisasiBanyak($media);
    }

    /**
     * Anime per musim (untuk impor katalog cadangan). Musim: winter/spring/summer/fall.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function halamanMusim(int $tahun, string $musim, int $page, int $limit = 25): ?array
    {
        $query = 'query ($page: Int, $perPage: Int, $season: MediaSeason, $seasonYear: Int) { Page(page: $page, perPage: $perPage) { media(type: ANIME, season: $season, seasonYear: $seasonYear, isAdult: false, sort: POPULARITY_DESC) { '.self::FIELDS.' } } }';
        $media = $this->query($query, [
            'page' => $page,
            'perPage' => $limit,
            'season' => strtoupper($musim),
            'seasonYear' => $tahun,
        ]);

        return $media === null ? null : $this->normalisasiBanyak($media);
    }

    /**
     * AniList kadang mengirim URL playlist di trailer.id, bukan ID video.
     */
    private function idYoutube(?string $site, ?string $id): ?string
    {
        if ((string) $site !== 'youtube' || blank($id)) {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return $id;
        }

        if (preg_match('/(?:v=|\/embed\/|youtu\.be\/)([A-Za-z0-9_-]{11})/', $id, $cocok)) {
            return $cocok[1];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $media
     * @return array<int, array<string, mixed>>
     */
    private function normalisasiBanyak(array $media): array
    {
        $hasil = [];
        foreach ($media as $m) {
            $row = $this->normalisasi($m);
            if ($row !== null) {
                $hasil[] = $row;
            }
        }

        return $hasil;
    }

    /**
     * Ubah satu item AniList menjadi data siap simpan (bentuk sama dengan Jikan).
     *
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>|null
     */
    public function normalisasi(array $m): ?array
    {
        $judul = trim((string) ($m['title']['romaji'] ?? ''));
        if ($judul === '') {
            $judul = trim((string) ($m['title']['english'] ?? ''));
        }
        if ($judul === '') {
            return null;
        }

        $english = trim((string) ($m['title']['english'] ?? ''));
        $desc = (string) ($m['description'] ?? '');
        $desc = preg_replace('/<br\s*\/?>/i', "\n", $desc);
        $desc = trim(html_entity_decode(strip_tags((string) $desc), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $malId = isset($m['idMal']) ? (int) $m['idMal'] : 0;

        $tipe = match ((string) ($m['format'] ?? '')) {
            'TV', 'TV_SHORT' => 'TV',
            'MOVIE' => 'Movie',
            'OVA' => 'OVA',
            'ONA' => 'ONA',
            'SPECIAL' => 'Special',
            'MUSIC' => 'Music',
            default => null,
        };

        $statusTayang = match ((string) ($m['status'] ?? '')) {
            'FINISHED' => 'Finished',
            'RELEASING' => 'Airing',
            'NOT_YET_RELEASED' => 'Upcoming',
            default => null,
        };

        $studio = $m['studios']['nodes'][0]['name'] ?? null;

        $genres = array_values(array_filter(array_map(
            fn ($g) => trim((string) $g),
            is_array($m['genres'] ?? null) ? $m['genres'] : []
        )));
        foreach ($genres as $g) {
            if (in_array(strtolower($g), ['hentai', 'ecchi'], true)) {
                return null;
            }
        }

        return [
            'mal_id' => $malId > 0 ? $malId : null,
            'judul' => mb_substr($judul, 0, 200, 'UTF-8'),
            'judul_alternatif' => $english !== '' ? mb_substr($english, 0, 200, 'UTF-8') : null,
            'tahun' => isset($m['seasonYear']) ? (int) $m['seasonYear'] : null,
            'tipe' => $tipe,
            'status_tayang' => $statusTayang,
            'musim' => isset($m['season']) ? mb_strtolower((string) $m['season'], 'UTF-8') : null,
            'studio' => $studio ? mb_substr((string) $studio, 0, 120, 'UTF-8') : null,
            'skor' => isset($m['averageScore']) ? round(((float) $m['averageScore']) / 10, 2) : null,
            'episode' => isset($m['episodes']) ? (int) $m['episodes'] : null,
            'genre' => $genres !== [] ? mb_substr(implode(', ', $genres), 0, 200, 'UTF-8') : null,
            'sinopsis' => $desc !== '' ? mb_substr($desc, 0, 65000, 'UTF-8') : null,
            'poster_url' => $m['coverImage']['extraLarge'] ?? $m['coverImage']['large'] ?? null,
            'trailer_youtube_id' => $this->idYoutube($m['trailer']['site'] ?? null, $m['trailer']['id'] ?? null),
        ];
    }

    /**
     * Karakter & episode dari AniList (cadangan bila Jikan gagal/timeout).
     *
     * @return array{characters: array<int, array{nama: string, peran: string}>, episodes: array<int, array{nomor: int, judul: string, tanggal: string|null}>}|null
     */
    public function detail(int $idMal): ?array
    {
        $query = 'query ($idMal: Int) { Media(idMal: $idMal, type: ANIME) { characters(sort: [ROLE, RELEVANCE], perPage: 6) { edges { role node { name { full } image { medium } } } } streamingEpisodes { title } episodes } }';
        $media = $this->queryMedia($query, ['idMal' => $idMal]);
        if ($media === null) {
            return null;
        }

        $characters = [];
        foreach ($media['characters']['edges'] ?? [] as $edge) {
            $nama = trim((string) ($edge['node']['name']['full'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $peran = ($edge['role'] ?? '') === 'MAIN' ? 'Main' : 'Supporting';
            $characters[] = [
                'nama' => $nama,
                'peran' => $peran,
                'foto' => $edge['node']['image']['medium'] ?? null,
            ];
        }

        $episodes = [];
        $judulEp = $media['streamingEpisodes'] ?? [];
        if (is_array($judulEp) && $judulEp !== []) {
            foreach (array_values($judulEp) as $i => $ep) {
                $judul = trim((string) ($ep['title'] ?? ''));
                if ($judul !== '') {
                    $episodes[] = ['nomor' => $i + 1, 'judul' => $judul, 'tanggal' => null];
                }
            }
        }

        return ['characters' => $characters, 'episodes' => $episodes];
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>|null
     */
    private function queryMedia(string $query, array $variables): ?array
    {
        try {
            $res = $this->client->post('', [
                'json' => ['query' => $query, 'variables' => $variables],
                'http_errors' => false,
                'timeout' => 4,
            ]);
        } catch (GuzzleException $e) {
            return null;
        }

        if ($res->getStatusCode() !== 200) {
            return null;
        }

        $json = json_decode((string) $res->getBody(), true);
        $media = $json['data']['Media'] ?? null;

        return is_array($media) ? $media : null;
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    private function queryData(string $query, array $variables): array
    {
        $json = $this->post($query, $variables, 15);

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<int, array<string, mixed>>|null
     */
    private function query(string $query, array $variables): ?array
    {
        $json = $this->post($query, $variables);
        $media = $json['data']['Page']['media'] ?? null;

        return is_array($media) ? $media : null;
    }

    /**
     * Kirim query GraphQL; bila kena 429 (rate limit), tunggu sesuai header Retry-After lalu coba sekali lagi.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>|null
     */
    private function post(string $query, array $variables, ?int $timeout = null): ?array
    {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $opsi = ['json' => ['query' => $query, 'variables' => $variables], 'http_errors' => false];
                if ($timeout !== null) {
                    $opsi['timeout'] = $timeout;
                }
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

            if ($status !== 200) {
                return null;
            }

            $json = json_decode((string) $res->getBody(), true);

            return is_array($json) ? $json : null;
        }

        return null;
    }
}
