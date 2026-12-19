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

class RombakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_melihat_bagian_pribadi_di_beranda(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create(['judul' => 'Anime Pribadi', 'episode' => 12]);
        UserAnime::create([
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'status' => 'Sedang ditonton',
            'favorit' => true,
            'episode_ditonton' => 4,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Lanjut Menonton')
            ->assertDontSee('Sedang ditonton')
            ->assertDontSee('Anime Pribadi')
            ->assertDontSee('Favorit');
    }

    public function test_beranda_user_login_hanya_menampilkan_daftar_miliknya(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $animeA = Anime::create(['judul' => 'Milik A', 'episode' => 12]);
        $animeB = Anime::create(['judul' => 'Milik B', 'episode' => 12]);

        UserAnime::create(['user_id' => $a->id, 'anime_id' => $animeA->id, 'status' => 'Sedang ditonton']);
        UserAnime::create(['user_id' => $b->id, 'anime_id' => $animeB->id, 'status' => 'Sedang ditonton']);

        $this->actingAs($a)->get('/')
            ->assertOk()
            ->assertSee('Lanjut Menonton')
            ->assertSee('Milik A')
            ->assertDontSee('Milik B');
    }

    public function test_modal_tambah_menyimpan_dan_hapus_dari_my_list(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create(['judul' => 'Katalog Umum', 'episode' => 12]);

        $this->actingAs($user)->post("/anime/{$anime->id}/tambah", [
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 3,
            'skor' => 8.5,
            'favorit' => 1,
            'catatan' => 'Seru',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_anime', [
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 3,
            'favorit' => true,
            'catatan' => 'Seru',
        ]);

        $this->actingAs($user)->delete("/anime/{$anime->id}/daftar")->assertRedirect();
        $this->assertDatabaseMissing('user_anime', ['user_id' => $user->id, 'anime_id' => $anime->id]);
        $this->assertDatabaseHas('anime', ['id' => $anime->id]);
    }

    public function test_progres_otomatis_selesai_dan_mengisi_status(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create(['judul' => 'Katalog Umum', 'episode' => 12]);

        $this->actingAs($user)->postJson("/anime/{$anime->id}/favorit")->assertOk()->assertJson(['favorit' => true]);
        $this->actingAs($user)->patchJson("/anime/{$anime->id}/progres", ['episode_ditonton' => 12])
            ->assertOk()->assertJson(['status' => 'Selesai', 'episode_ditonton' => 12]);

        $this->assertDatabaseCount('user_anime', 1);
        $this->assertDatabaseHas('anime', ['id' => $anime->id, 'judul' => 'Katalog Umum']);
    }

    public function test_katalog_otomatis_menyimpan_hasil_pencarian_api(): void
    {
        config(['services.auto_catalog' => true]);

        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->with('Frieren')->andReturn([[
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'judul_alternatif' => "Frieren: Beyond Journey's End",
                'tahun' => 2023,
                'skor' => 9.29,
                'episode' => 28,
                'genre' => 'Adventure, Drama, Fantasy',
                'sinopsis' => 'Sinopsis',
                'poster_url' => 'https://example.test/poster.jpg',
                'trailer_youtube_id' => null,
            ]]);
        });

        $this->get('/anivibe?q=Frieren')->assertOk()->assertSee('Sousou no Frieren');
        $this->assertDatabaseHas('anime', ['mal_id' => 52991, 'judul' => 'Sousou no Frieren']);
    }

    public function test_katalog_menampilkan_pesan_ramah_saat_api_gagal(): void
    {
        config(['services.auto_catalog' => true]);

        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->andReturn(null);
        });

        $this->get('/anivibe?q=Frieren')
            ->assertOk()
            ->assertSee('Jikan dan AniList sedang tidak bisa dihubungi');
    }

    public function test_beranda_season_menyaring_anime_lama_dan_mengurutkan_skor(): void
    {
        config(['services.auto_catalog' => true]);
        $tahunIni = (int) date('Y');

        $this->mock(AnimeApiService::class, function ($mock) use ($tahunIni) {
            $mock->shouldReceive('berjalan')->once()->andReturn([
                [
                    'mal_id' => 91001,
                    'judul' => 'One Piece Lama',
                    'judul_alternatif' => null,
                    'tahun' => 1999,
                    'tipe' => 'TV',
                    'status_tayang' => 'Airing',
                    'musim' => 'fall',
                    'studio' => 'Studio Uji',
                    'skor' => 8.7,
                    'episode' => null,
                    'genre' => 'Action',
                    'sinopsis' => 'Sinopsis lama.',
                    'poster_url' => null,
                    'trailer_youtube_id' => null,
                ],
                [
                    'mal_id' => 91002,
                    'judul' => 'Musim Skor Rendah',
                    'judul_alternatif' => null,
                    'tahun' => $tahunIni,
                    'tipe' => 'TV',
                    'status_tayang' => 'Airing',
                    'musim' => 'fall',
                    'studio' => 'Studio Uji',
                    'skor' => 7.0,
                    'episode' => 12,
                    'genre' => 'Action',
                    'sinopsis' => 'Sinopsis.',
                    'poster_url' => null,
                    'trailer_youtube_id' => null,
                ],
                [
                    'mal_id' => 91003,
                    'judul' => 'Musim Skor Tinggi',
                    'judul_alternatif' => null,
                    'tahun' => $tahunIni,
                    'tipe' => 'TV',
                    'status_tayang' => 'Airing',
                    'musim' => 'fall',
                    'studio' => 'Studio Uji',
                    'skor' => 8.4,
                    'episode' => 12,
                    'genre' => 'Action',
                    'sinopsis' => 'Sinopsis.',
                    'poster_url' => null,
                    'trailer_youtube_id' => null,
                ],
            ]);
        });

        $this->get('/beranda/season')
            ->assertOk()
            ->assertDontSee('One Piece Lama')
            ->assertSeeInOrder(['Musim Skor Tinggi', 'Musim Skor Rendah']);
    }

    public function test_berjalan_di_cache_enam_jam(): void
    {
        $this->partialMock(JikanService::class, function ($mock) {
            $mock->shouldReceive('halaman')->once()->with('seasons/now', ['page' => 1, 'limit' => 24])
                ->andReturn([[
                    'mal_id' => 52991,
                    'title' => 'Sousou no Frieren',
                    'year' => 2023,
                    'score' => 9.29,
                    'episodes' => 28,
                    'genres' => [['name' => 'Adventure']],
                    'synopsis' => 'Sinopsis',
                    'images' => ['jpg' => ['large_image_url' => 'https://example.test/p.jpg']],
                    'trailer' => ['youtube_id' => 'abc'],
                ]]);
        });
        $this->mock(AniListService::class)->shouldNotReceive('halamanBerjalan');

        $api = app(AnimeApiService::class);
        $pertama = $api->berjalan(24);
        $kedua = $api->berjalan(24);

        $this->assertCount(1, $pertama);
        $this->assertSame('Sousou no Frieren', $kedua[0]['judul']);
    }
}
