<?php

namespace App\Services;

use App\Models\Anime;
use Illuminate\Support\Facades\Http;

class AnimeRecommendationService
{
    public function suggest(int $limit = 6, bool $pakaiAi = true): array
    {
        $profil = $this->profilRasa();
        $kandidat = $this->kandidat();
        $acuan = $this->ringkasAcuan($profil);

        if ($kandidat->isEmpty()) {
            return ['mode' => 'kosong', 'catatan' => 'Belum ada anime yang belum ditonton dengan skor di koleksi.', 'acuan' => $acuan, 'saran' => []];
        }

        $pilihan = $this->pilihHeuristik($kandidat, $profil, $limit);

        if ($pakaiAi && $this->aiSiap()) {
            $ai = $this->pilihAi($kandidat, $profil, $limit);
            if ($ai !== null) {
                return ['mode' => 'ai', 'catatan' => 'Saran dipilih AI berdasarkan selera tontonanmu.', 'acuan' => $acuan, 'saran' => $ai];
            }
        }

        return [
            'mode' => 'heuristik',
            'catatan' => $this->aiSiap()
                ? 'AI gagal dihubungi, memakai saran lokal dari skor dan genre favoritmu.'
                : 'AI belum dikonfigurasi (OPENAI_API_KEY kosong), memakai saran lokal dari skor dan genre favoritmu.',
            'acuan' => $acuan,
            'saran' => $pilihan,
        ];
    }

    private function ringkasAcuan(array $profil): array
    {
        $genre = array_slice(array_keys($profil['genre']), 0, 5);

        return [
            'jumlah_ditonton' => $profil['jumlah_ditonton'],
            'genre_favorit' => $genre,
            'contoh_judul' => array_slice($profil['judul_patokan'], 0, 5),
            'cara_kerja' => 'Saran diambil dari anime berstatus "Belum ditonton" di koleksimu, lalu diurutkan berdasarkan kecocokan genre dengan yang pernah kamu tonton dan skor rata-rata MyAnimeList. Anime favorit dan berstatus "Selesai" diberi bobot lebih besar.',
        ];
    }

    private function profilRasa(): array
    {
        $ditonton = Anime::where(function ($q) {
            $q->where('favorit', true)
                ->orWhereIn('status', ['Selesai', 'Sedang ditonton'])
                ->orWhere('episode_ditonton', '>', 0);
        })->get(['judul', 'genre', 'status', 'skor', 'favorit']);

        $genre = [];
        foreach ($ditonton as $a) {
            $bobot = 1;
            if ($a->favorit) {
                $bobot += 2;
            }
            if ($a->status === 'Selesai') {
                $bobot += 1;
            }
            if ($a->skor !== null) {
                $bobot += max(0, min(2, ((float) $a->skor - 5) / 2.5));
            }
            foreach ($a->genre_list as $g) {
                $key = mb_strtolower($g, 'UTF-8');
                $genre[$key] = ($genre[$key] ?? 0) + $bobot;
            }
        }
        arsort($genre);

        return [
            'jumlah_ditonton' => $ditonton->count(),
            'judul_ditonton' => $ditonton->pluck('judul')->take(20)->all(),
            'judul_patokan' => $ditonton->sortByDesc(fn ($a) => ($a->favorit ? 1 : 0) * 10 + (float) $a->skor)->pluck('judul')->values()->all(),
            'genre' => $genre,
        ];
    }

    private function kandidat()
    {
        return Anime::query()
            ->where('status', 'Belum ditonton')
            ->where(function ($q) {
                $q->whereNull('episode_ditonton')->orWhere('episode_ditonton', 0);
            })
            ->where('skor', '>=', 6.0)
            ->whereNotNull('poster_url')
            ->where('genre', '!=', '')
            ->inRandomOrder()
            ->limit(600)
            ->get(['id', 'judul', 'judul_alternatif', 'tahun', 'genre', 'skor', 'episode', 'sinopsis', 'poster_url']);
    }

    private function skorHeuristik(Anime $a, array $profil): float
    {
        $skor = (float) $a->skor;
        $genreProfil = $profil['genre'];
        if (!$genreProfil) {
            return $skor;
        }
        $maks = max($genreProfil) ?: 1;
        $cocok = 0.0;
        foreach ($a->genre_list as $g) {
            $key = mb_strtolower($g, 'UTF-8');
            if (isset($genreProfil[$key])) {
                $cocok += $genreProfil[$key] / $maks;
            }
        }
        return $skor + min(3.0, $cocok * 1.5);
    }

    private function pilihHeuristik($kandidat, array $profil, int $limit): array
    {
        $diurut = $kandidat
            ->sortByDesc(fn ($a) => $this->skorHeuristik($a, $profil))
            ->take($limit);

        $genreFavorit = array_slice(array_keys($profil['genre']), 0, 3);

        return $diurut->map(function ($a) use ($genreFavorit) {
            $cocok = array_values(array_intersect(
                array_map(fn ($g) => mb_strtolower($g, 'UTF-8'), $a->genre_list),
                $genreFavorit
            ));
            $alasan = $cocok
                ? 'Cocok dengan genre favoritmu (' . implode(', ', array_unique($cocok)) . ') dan skor ' . number_format((float) $a->skor, 1) . '.'
                : 'Skor tinggi (' . number_format((float) $a->skor, 1) . ') dan bagus untuk mulai menonton.';

            return $this->formatSaran($a, $alasan);
        })->values()->all();
    }

    private function pilihAi($kandidat, array $profil, int $limit): ?array
    {
        $genres = array_slice(array_keys($profil['genre']), 0, 5);
        $pool = $kandidat->sortByDesc(fn ($a) => $this->skorHeuristik($a, $profil))->take(30);

        $daftar = $pool->map(fn ($a) => [
            'id' => $a->id,
            'judul' => $a->judul,
            'tahun' => $a->tahun,
            'skor' => (float) $a->skor,
            'episode' => $a->episode,
            'genre' => $a->genre,
            'sinopsis' => mb_substr((string) $a->sinopsis, 0, 240),
        ])->values()->all();

        $pesan = "Profil penonton: sudah menonton " . (implode(', ', $profil['judul_ditonton']) ?: '-') . ". "
            . "Genre favorit: " . (implode(', ', $genres) ?: '-') . ".\n"
            . "Pilih {$limit} anime dari daftar kandidat ini yang paling cocok untuk ditonton berikutnya. "
            . "Balas HANYA JSON array berisi objek {\"id\": <id kandidat>, \"alasan\": \"<alasan singkat dalam bahasa Indonesia, maks 1 kalimat>\"}. "
            . "Jangan memilih id di luar daftar.\n\nKandidat:\n" . json_encode($daftar, JSON_UNESCAPED_UNICODE);

        try {
            $res = Http::timeout(40)
                ->withToken((string) config('services.openai.key'))
                ->acceptJson()
                ->post(rtrim((string) config('services.openai.base_url'), '/') . '/chat/completions', [
                    'model' => config('services.openai.model'),
                    'temperature' => 0.7,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Kamu asisten rekomendasi anime yang singkat dan akurat. Jawab hanya dalam JSON valid.'],
                        ['role' => 'user', 'content' => $pesan . "\n\nFormat wajib: {\"saran\":[{\"id\":..,\"alasan\":\"..\"}]}"],
                    ],
                ]);

            if (!$res->successful()) {
                return null;
            }

            $content = (string) $res->json('choices.0.message.content');
            $json = json_decode($content, true);
            if (!is_array($json)) {
                return null;
            }
            $items = $json['saran'] ?? (array_is_list($json) ? $json : []);
            if (!is_array($items)) {
                return null;
            }

            $byId = $pool->keyBy('id');
            $hasil = [];
            foreach ($items as $it) {
                $id = (int) ($it['id'] ?? 0);
                if (!isset($byId[$id])) {
                    continue;
                }
                $alasan = trim((string) ($it['alasan'] ?? ''));
                $hasil[] = $this->formatSaran($byId[$id], $alasan ?: 'Dipilih AI sesuai selera tontonanmu.');
                if (count($hasil) >= $limit) {
                    break;
                }
            }

            return $hasil ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function aiSiap(): bool
    {
        return trim((string) config('services.openai.key')) !== '';
    }

    private function formatSaran(Anime $a, string $alasan): array
    {
        return [
            'id' => $a->id,
            'judul' => $a->judul,
            'tahun' => $a->tahun,
            'skor' => $a->skor,
            'episode' => $a->episode,
            'genre' => $a->genre,
            'poster_url' => $a->poster_url,
            'alasan' => $alasan,
            'url' => route('anime.show', $a),
        ];
    }
}
