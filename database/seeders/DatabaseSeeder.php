<?php

namespace Database\Seeders;

use App\Models\Anime;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = (string) env('ADMIN_PASSWORD');
        if ($adminPassword === '') {
            $adminPassword = \Illuminate\Support\Str::password(24);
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

        $rakAdmin = Rak::firstOrCreate(
            ['user_id' => $admin->id, 'nama_rak' => 'Rak Admin'],
            ['deskripsi' => 'Koleksi pilihan admin.']
        );

        $rakUser = Rak::firstOrCreate(
            ['user_id' => $user->id, 'nama_rak' => 'Tontonan Favorit'],
            ['deskripsi' => 'Rak pribadi pengguna.']
        );

        $contoh = [
            [
                'judul' => 'Frieren: Beyond Journey\'s End',
                'judul_alternatif' => 'Sousou no Frieren',
                'tahun' => 2023,
                'status' => 'Selesai',
                'genre' => 'Adventure, Drama, Fantasy',
                'favorit' => true,
                'skor' => 9.2,
                'episode' => 28,
                'episode_ditonton' => 28,
                'sinopsis' => 'Penyihir elf Frieren mengenang perjalanan bersama para pahlawan dan mencari arti hubungan manusia.',
                'user_id' => $admin->id,
                'rak_id' => $rakAdmin->id,
            ],
            [
                'judul' => 'Cowboy Bebop',
                'judul_alternatif' => 'Cowboy Bebop',
                'tahun' => 1998,
                'status' => 'Sedang ditonton',
                'genre' => 'Action, Adventure, Sci-Fi',
                'favorit' => true,
                'skor' => 8.8,
                'episode' => 26,
                'episode_ditonton' => 10,
                'sinopsis' => 'Kru pemburu bounty berkeliling tata surya dengan masa lalu masing-masing.',
                'user_id' => $user->id,
                'rak_id' => $rakUser->id,
            ],
            [
                'judul' => 'Fullmetal Alchemist: Brotherhood',
                'judul_alternatif' => 'Hagane no Renkinjutsushi: Fullmetal Alchemist',
                'tahun' => 2009,
                'status' => 'Belum ditonton',
                'genre' => 'Action, Adventure, Drama',
                'favorit' => false,
                'skor' => 9.1,
                'episode' => 64,
                'episode_ditonton' => 0,
                'sinopsis' => 'Dua kakak beradik mencari Batu Philosopher untuk mengembalikan tubuh mereka.',
                'user_id' => $admin->id,
                'rak_id' => $rakAdmin->id,
            ],
            [
                'judul' => 'Violet Evergarden',
                'judul_alternatif' => 'Violet Evergarden',
                'tahun' => 2018,
                'status' => 'Belum ditonton',
                'genre' => 'Drama, Fantasy',
                'favorit' => false,
                'skor' => 8.7,
                'episode' => 13,
                'episode_ditonton' => 0,
                'sinopsis' => 'Mantan tentara cilik bekerja sebagai penulis surat otomatis dan belajar memahami perasaan.',
                'user_id' => $user->id,
                'rak_id' => $rakUser->id,
            ],
        ];

        foreach ($contoh as $data) {
            Anime::firstOrCreate(['judul' => $data['judul']], $data);
        }
    }
}
