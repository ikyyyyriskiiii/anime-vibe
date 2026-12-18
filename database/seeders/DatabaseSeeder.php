<?php

namespace Database\Seeders;

use App\Models\Anime;
use App\Models\User;
use App\Models\UserAnime;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = (string) env('ADMIN_PASSWORD');
        if ($adminPassword === '') {
            $adminPassword = Str::password(24);
            $this->command?->warn('ADMIN_PASSWORD kosong; akun admin diberi sandi acak yang tidak diketahui.');
        }
        $demoPassword = (string) (env('DEMO_PASSWORD') ?: 'password');

        $admin = User::updateOrCreate(
            ['email' => 'admin@animevibe.test'],
            [
                'name' => 'Admin Anime Vibe',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'user@animevibe.test'],
            [
                'name' => 'Pengguna Anime Vibe',
                'password' => Hash::make($demoPassword),
                'role' => 'user',
            ]
        );

        // Database anime master (global, seperti MyAnimeList).
        $katalog = [
            [
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'judul_alternatif' => "Frieren: Beyond Journey's End",
                'tahun' => 2023,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'musim' => 'fall',
                'studio' => 'Madhouse',
                'genre' => 'Adventure, Drama, Fantasy',
                'skor' => 9.29,
                'episode' => 28,
                'sinopsis' => 'Penyihir elf Frieren mengenang perjalanan bersama para pahlawan dan mencari arti hubungan manusia.',
                'poster_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx154587-qQTzQnEJJ3oB.jpg',
            ],
            [
                'mal_id' => 1,
                'judul' => 'Cowboy Bebop',
                'judul_alternatif' => 'Cowboy Bebop',
                'tahun' => 1998,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'musim' => 'spring',
                'studio' => 'Sunrise',
                'genre' => 'Action, Adventure, Sci-Fi',
                'skor' => 8.75,
                'episode' => 26,
                'sinopsis' => 'Kru pemburu bounty berkeliling tata surya dengan masa lalu masing-masing.',
                'poster_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx1-GCsPm7waJ4kS.png',
            ],
            [
                'mal_id' => 5114,
                'judul' => 'Fullmetal Alchemist: Brotherhood',
                'judul_alternatif' => 'Hagane no Renkinjutsushi: Fullmetal Alchemist',
                'tahun' => 2009,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'musim' => 'spring',
                'studio' => 'Bones',
                'genre' => 'Action, Adventure, Drama',
                'skor' => 9.1,
                'episode' => 64,
                'sinopsis' => 'Dua kakak beradik mencari Batu Philosopher untuk mengembalikan tubuh mereka.',
                'poster_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx5114-nSWCgQlmOMtj.jpg',
            ],
            [
                'mal_id' => 33352,
                'judul' => 'Violet Evergarden',
                'judul_alternatif' => 'Violet Evergarden',
                'tahun' => 2018,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'musim' => 'winter',
                'studio' => 'Kyoto Animation',
                'genre' => 'Drama, Fantasy',
                'skor' => 8.67,
                'episode' => 13,
                'sinopsis' => 'Mantan tentara cilik bekerja sebagai penulis surat otomatis dan belajar memahami perasaan.',
                'poster_url' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx21827-ubzq619ZA2E9.png',
            ],
        ];

        $anime = [];
        foreach ($katalog as $data) {
            $anime[$data['mal_id']] = Anime::updateOrCreate(['mal_id' => $data['mal_id']], $data);
        }

        // Daftar pribadi contoh (user_anime).
        $daftarAdmin = [
            52991 => ['status' => 'Selesai', 'episode_ditonton' => 28, 'skor' => 9.2, 'favorit' => true],
            5114 => ['status' => 'Belum ditonton', 'episode_ditonton' => 0, 'skor' => null, 'favorit' => false],
        ];
        foreach ($daftarAdmin as $malId => $entri) {
            UserAnime::updateOrCreate(
                ['user_id' => $admin->id, 'anime_id' => $anime[$malId]->id],
                $entri
            );
        }

        $daftarUser = [
            1 => ['status' => 'Sedang ditonton', 'episode_ditonton' => 10, 'skor' => 8.8, 'favorit' => true],
            33352 => ['status' => 'Belum ditonton', 'episode_ditonton' => 0, 'skor' => null, 'favorit' => false],
        ];
        foreach ($daftarUser as $malId => $entri) {
            UserAnime::updateOrCreate(
                ['user_id' => $user->id, 'anime_id' => $anime[$malId]->id],
                $entri
            );
        }
    }
}
