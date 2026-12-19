<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use App\Models\UserAnime;
use App\Services\AniListService;
use App\Services\AnimeApiService;
use App\Services\JikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FigmaDesainTest extends TestCase
{
    use RefreshDatabase;

    private function buatAnime(array $atribut = []): Anime
    {
        return Anime::create(array_merge([
            'judul' => 'Anime Uji',
            'tahun' => 2024,
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Studio Uji',
            'genre' => 'Action, Drama',
            'skor' => 8.0,
            'episode' => 12,
            'sinopsis' => 'Sinopsis uji.',
        ], $atribut));
    }

    private function buatUser(string $email = 'pengguna@example.test', string $role = 'user'): User
    {
        return User::create([
            'name' => 'Pengguna Uji',
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => $role,
        ]);
    }

    public function test_beranda_tamu_menampilkan_komponen_figma(): void
    {
        $this->buatAnime(['judul' => 'Top Satu', 'skor' => 9.5]);

        config(['services.auto_catalog' => true]);
        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('berjalan')->once()->andReturn([[
                'mal_id' => 90001,
                'judul' => 'Hero Pertama',
                'judul_alternatif' => 'First Hero',
                'tahun' => 2026,
                'tipe' => 'TV',
                'status_tayang' => 'Airing',
                'musim' => 'fall',
                'studio' => 'Studio Hero',
                'skor' => 8.4,
                'episode' => 12,
                'genre' => 'Action, Fantasy',
                'sinopsis' => 'Sinopsis hero.',
                'poster_url' => 'https://example.test/hero.jpg',
                'trailer_youtube_id' => null,
            ]]);
        });

        $this->get('/')
            ->assertOk()
            ->assertSee('data-home-season', false)
            ->assertSee('home-skeleton', false)
            ->assertSee('aria-busy="true"', false)
            ->assertSee('Anime Teratas')
            ->assertDontSee('Mingguan')
            ->assertDontSee('Bulanan')
            ->assertSee('Top Satu')
            ->assertSee('GRATIS SEPENUHNYA')
            ->assertSee('Buat akun gratis')
            ->assertSee('Paling Populer')
            ->assertSee('Powered by Jikan API')
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Ketentuan Penggunaan')
            ->assertDontSee('Lanjut Menonton')
            ->assertDontSee('Favorit');

        $this->get('/beranda/season')
            ->assertOk()
            ->assertSee('data-hero', false)
            ->assertSee('MUSIM INI')
            ->assertSee('Hero Pertama')
            ->assertSee('Tambah ke Daftar Saya')
            ->assertSee('Lihat Detail')
            ->assertSee('Musim Ini');
    }

    public function test_katalog_filter_dan_urutan_skor(): void
    {
        $this->buatAnime(['judul' => 'Skor Tinggi', 'skor' => 9.2, 'tipe' => 'Movie', 'tahun' => 2024]);
        $this->buatAnime(['judul' => 'Skor Rendah', 'skor' => 7.1, 'tipe' => 'TV', 'tahun' => 2023]);

        $this->get('/anivibe')
            ->assertOk()
            ->assertSee('Paling Populer')
            ->assertSeeInOrder(['Skor Tinggi', 'Skor Rendah'])
            ->assertSee('Menampilkan 1&ndash;2 dari 2 anime', false)
            ->assertSee('Urutkan: Populer')
            ->assertSee('Diperbarui dari Jikan');

        $this->get('/anivibe?tipe=Movie')
            ->assertOk()
            ->assertSee('Skor Tinggi')
            ->assertDontSee('Skor Rendah');

        $this->get('/anivibe?tahun=2023')
            ->assertOk()
            ->assertSee('Skor Rendah')
            ->assertDontSee('Skor Tinggi');

        $this->get('/anivibe?musim=fall&tahun=2024&sort=tahun')
            ->assertOk()
            ->assertSee('Skor Tinggi');
    }

    public function test_detail_menampilkan_episodes_dan_related(): void
    {
        $anime = $this->buatAnime(['judul' => 'Detail Uji', 'episode' => 8, 'genre' => 'Action, Fantasy']);
        $this->buatAnime(['judul' => 'Related Uji', 'episode' => 12, 'genre' => 'Action, Drama', 'skor' => 9.0]);

        $this->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee('Detail Uji')
            ->assertSee('Sinopsis')
            ->assertSee('Episode')
            ->assertSee('Lihat semua episode (8)')
            ->assertSee('Episode 8')
            ->assertSee('Anime Terkait')
            ->assertSee('Related Uji')
            ->assertSee('Tambah ke Daftar Saya');
    }

    public function test_my_list_menampilkan_label_indonesia_dan_filter_pencarian(): void
    {
        $user = $this->buatUser();
        $anime = $this->buatAnime(['judul' => 'Daftar Satu', 'skor' => 8.5, 'episode' => 12]);
        $lain = $this->buatAnime(['judul' => 'Daftar Dua', 'skor' => 7.0, 'episode' => 24]);

        UserAnime::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 4,
            'skor' => 8,
            'favorit' => true,
        ]);
        UserAnime::create([
            'user_id' => $user->id,
            'anime_id' => $lain->id,
            'status' => 'Selesai',
            'episode_ditonton' => 24,
            'skor' => 9,
        ]);

        $this->actingAs($user)->get('/my-list')
            ->assertOk()
            ->assertSee('Daftar Saya')
            ->assertSee('Lacak semua yang kamu tonton, skor, dan progresmu.')
            ->assertSee('Tambah Anime')
            ->assertSee('SEDANG DITONTON')
            ->assertSee('Sedang ditonton')
            ->assertSee('Selesai')
            ->assertSee('Belum ditonton')
            ->assertSee('EPISODE')
            ->assertSee('Perbarui progres')
            ->assertSee('Menampilkan 1&ndash;2 dari 2 anime di daftar kamu', false)
            ->assertSee('Daftar Satu')
            ->assertSee('Daftar Dua');

        $this->actingAs($user)->get('/my-list?q=Daftar Satu')
            ->assertOk()
            ->assertSee('Daftar Satu')
            ->assertDontSee('Daftar Dua');

        $this->actingAs($user)->get('/my-list?status=Selesai')
            ->assertOk()
            ->assertSee('Daftar Dua')
            ->assertDontSee('Daftar Satu');
    }

    public function test_tanpa_fallback_anilist_tidak_dipanggil_dan_pesan_jikan_saja(): void
    {
        config(['services.anilist_fallback' => false]);

        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('cari')->once()->andReturn(null);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldNotReceive('cari');

        $this->assertNull(app(AnimeApiService::class)->cari('Frieren'));

        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->andReturn(null);
        });

        $user = $this->buatUser('tanpafallback@example.test');
        $this->actingAs($user)
            ->getJson('/anime/cari-jikan?q=Frieren')
            ->assertStatus(502)
            ->assertJsonPath('error', 'Jikan sedang tidak bisa dihubungi. Coba lagi nanti.');
    }

    public function test_detail_tambahan_jikan_lalu_fallback_generate(): void
    {
        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('halamanCepat')
            ->with('anime/52991/characters')
            ->once()
            ->andReturn([[
                'character' => [
                    'name' => 'Frieren',
                    'images' => ['jpg' => ['image_url' => 'https://example.test/frieren.jpg']],
                ],
                'role' => 'Main',
            ]]);
        $jikan->shouldReceive('halamanCepat')
            ->with('anime/52991/episodes', ['page' => 1])
            ->once()
            ->andReturn([['mal_id' => 1, 'title' => 'The Journey Ends', 'aired' => '2023-09-29T00:00:00+00:00']]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldNotReceive('detail');

        $hasil = app(AnimeApiService::class)->detailTambahan(52991, 28);

        $this->assertSame('Frieren', $hasil['characters'][0]['nama']);
        $this->assertSame('Main', $hasil['characters'][0]['peran']);
        $this->assertSame('https://example.test/frieren.jpg', $hasil['characters'][0]['foto']);
        $this->assertSame(1, $hasil['episodes'][0]['nomor']);
        $this->assertSame('The Journey Ends', $hasil['episodes'][0]['judul']);
        $this->assertSame('Sep 29, 2023', $hasil['episodes'][0]['tanggal']);
    }

    public function test_detail_tambahan_memakai_anilist_lalu_generate_episode(): void
    {
        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('halamanCepat')->andReturn(null);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('detail')->once()->with(777)->andReturn([
            'characters' => [['nama' => 'Karakter AL', 'peran' => 'Supporting']],
            'episodes' => [['nomor' => 1, 'judul' => 'Episode AL', 'tanggal' => null]],
        ]);

        $hasil = app(AnimeApiService::class)->detailTambahan(777, 5);
        $this->assertSame('Karakter AL', $hasil['characters'][0]['nama']);
        $this->assertSame('Episode AL', $hasil['episodes'][0]['judul']);

        $jikan2 = $this->mock(JikanService::class);
        $jikan2->shouldReceive('halamanCepat')->andReturn(null);
        $anilist2 = $this->mock(AniListService::class);
        $anilist2->shouldReceive('detail')->once()->with(888)->andReturn(null);

        $hasil2 = app(AnimeApiService::class)->detailTambahan(888, 3);
        $this->assertCount(3, $hasil2['episodes']);
        $this->assertSame('Episode 3', $hasil2['episodes'][2]['judul']);
    }

    public function test_normalisasi_metadata_tipe_status_musim_studio(): void
    {
        $jikan = (new JikanService)->normalisasi([
            'mal_id' => 52991,
            'title' => 'Sousou no Frieren',
            'year' => 2023,
            'type' => 'TV',
            'status' => 'Finished Airing',
            'season' => 'Fall',
            'studios' => [['name' => 'Madhouse']],
        ]);
        $this->assertSame('TV', $jikan['tipe']);
        $this->assertSame('Finished', $jikan['status_tayang']);
        $this->assertSame('fall', $jikan['musim']);
        $this->assertSame('Madhouse', $jikan['studio']);

        $anilist = (new AniListService)->normalisasi([
            'idMal' => 154587,
            'title' => ['romaji' => 'Sousou no Frieren'],
            'seasonYear' => 2023,
            'format' => 'TV_SHORT',
            'status' => 'RELEASING',
            'season' => 'FALL',
            'studios' => ['nodes' => [['name' => 'Madhouse']]],
        ]);
        $this->assertSame('TV', $anilist['tipe']);
        $this->assertSame('Airing', $anilist['status_tayang']);
        $this->assertSame('fall', $anilist['musim']);
        $this->assertSame('Madhouse', $anilist['studio']);
    }

    public function test_flash_message_tampil_sebagai_toast(): void
    {
        $this->withSession(['success' => 'Berhasil masuk.'])
            ->get('/')
            ->assertOk()
            ->assertSee('toast-stack', false)
            ->assertSee('toast toast-sukses', false)
            ->assertSee('Berhasil masuk.')
            ->assertDontSee('alert-sukses', false);

        $this->withSession(['error' => 'Email atau kata sandi salah.'])
            ->get('/')
            ->assertOk()
            ->assertSee('toast toast-error', false)
            ->assertSee('Email atau kata sandi salah.');
    }

    public function test_anime_tanpa_poster_menampilkan_placeholder(): void
    {
        $anime = $this->buatAnime(['judul' => 'Tanpa Gambar', 'poster_url' => null]);

        $this->get('/anivibe')
            ->assertOk()
            ->assertSee('poster-fallback', false)
            ->assertDontSee('No Poster');

        $this->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee('poster-fallback', false)
            ->assertSee('--fb-hue:', false);
    }

    public function test_halaman_statis_auth_dan_resource_api_baru(): void
    {
        $this->get('/privasi')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/ketentuan')->assertOk()->assertSee('Ketentuan Penggunaan');
        $this->get('/lupa-sandi')->assertOk()->assertSee('Lupa Kata Sandi');

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('Lupa kata sandi?')
            ->assertDontSee('Continue with Google');

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Buat akun')
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Ketentuan Penggunaan')
            ->assertSee('Kebijakan Privasi');

        $anime = $this->buatAnime(['judul' => 'Resource Uji', 'tipe' => 'Movie', 'studio' => 'Studio API']);

        $this->getJson("/api/anime/{$anime->id}")
            ->assertOk()
            ->assertJsonPath('data.tipe', 'Movie')
            ->assertJsonPath('data.studio', 'Studio API')
            ->assertJsonPath('data.status_tayang', 'Finished')
            ->assertJsonPath('data.musim', 'fall');
    }
}
