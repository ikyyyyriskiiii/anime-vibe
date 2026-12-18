<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Services\AniListService;
use App\Services\AnimeApiService;
use App\Services\JikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerkayaKatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_mengisi_metadata_kosong_dari_anilist(): void
    {
        $anime = Anime::create([
            'judul' => 'Sousou no Frieren',
            'tahun' => 2023,
            'skor' => 9.0,
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanPopuler')
            ->with(1, 50, 'SCORE_DESC')
            ->once()
            ->andReturn([[
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'judul_alternatif' => "Frieren: Beyond Journey's End",
                'tahun' => 2023,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'musim' => 'fall',
                'studio' => 'Madhouse',
                'trailer_youtube_id' => 'o8qC1KpQ4gM',
            ]]);
        $anilist->shouldNotReceive('cariBanyak');
        $anilist->shouldNotReceive('cari');

        $this->artisan('anime:perkaya', ['--limit' => 1, '--sleep' => 0])
            ->assertExitCode(0);

        $anime->refresh();
        $this->assertSame(52991, $anime->mal_id);
        $this->assertSame('TV', $anime->tipe);
        $this->assertSame('Finished', $anime->status_tayang);
        $this->assertSame('fall', $anime->musim);
        $this->assertSame('Madhouse', $anime->studio);
        $this->assertSame('o8qC1KpQ4gM', $anime->trailer_youtube_id);
    }

    public function test_command_tidak_menimpa_data_yang_sudah_ada(): void
    {
        $anime = Anime::create([
            'judul' => 'Sousou no Frieren',
            'tahun' => 2023,
            'tipe' => 'Movie',
            'studio' => 'Studio Lama',
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanPopuler')
            ->once()
            ->andReturn([[
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'tahun' => 2023,
                'tipe' => 'TV',
                'status_tayang' => 'Finished',
                'studio' => 'Madhouse',
                'musim' => 'fall',
            ]]);

        $this->artisan('anime:perkaya', ['--limit' => 1, '--sleep' => 0])
            ->assertExitCode(0);

        $anime->refresh();
        $this->assertSame('Movie', $anime->tipe);
        $this->assertSame('Studio Lama', $anime->studio);
        $this->assertSame(52991, $anime->mal_id);
        $this->assertSame('fall', $anime->musim);
    }

    public function test_command_tidak_mengisi_mal_id_yang_sudah_dipakai_baris_lain(): void
    {
        Anime::create([
            'judul' => 'Frieren Asli',
            'mal_id' => 52991,
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Madhouse',
            'trailer_youtube_id' => 'abc',
        ]);
        $anime = Anime::create([
            'judul' => 'Frieren Kembar',
            'tahun' => 2023,
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Madhouse',
            'trailer_youtube_id' => 'abc',
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanPopuler')->once()->andReturn([[
            'mal_id' => 52991,
            'judul' => 'Frieren Kembar',
            'tahun' => 2023,
            'tipe' => 'TV',
        ]]);

        $this->artisan('anime:perkaya', ['--limit' => 1, '--sleep' => 0])
            ->assertExitCode(0);

        $anime->refresh();
        $this->assertNull($anime->mal_id);
        $this->assertSame('TV', $anime->tipe);
    }

    public function test_command_memakai_pencarian_judul_bila_tidak_ada_di_halaman(): void
    {
        $anime = Anime::create([
            'judul' => "Frieren: Beyond Journey's End",
            'tahun' => 2023,
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanPopuler')->once()->andReturn([[
            'mal_id' => 1,
            'judul' => 'Judul Lain',
            'tahun' => 2020,
        ]]);
        $anilist->shouldReceive('cariBanyak')
            ->once()
            ->andReturn([[
                'mal_id' => null,
                'judul' => 'Sousou no Frieren: Mahou',
                'tahun' => 2025,
            ]]);
        $anilist->shouldReceive('cari')
            ->with("Frieren: Beyond Journey's End")
            ->once()
            ->andReturn([
                [
                    'mal_id' => null,
                    'judul' => 'Sousou no Frieren: Mahou',
                    'tahun' => 2025,
                ],
                [
                    'mal_id' => 52991,
                    'judul' => 'Sousou no Frieren',
                    'judul_alternatif' => "Frieren: Beyond Journey's End",
                    'tahun' => 2023,
                    'tipe' => 'TV',
                    'studio' => 'Madhouse',
                ],
            ]);

        $this->artisan('anime:perkaya', ['--limit' => 1, '--sleep' => 0])
            ->assertExitCode(0);

        $anime->refresh();
        $this->assertSame(52991, $anime->mal_id);
        $this->assertSame('TV', $anime->tipe);
        $this->assertSame('Madhouse', $anime->studio);
    }

    public function test_kegagalan_api_di_cache_singkat_sehingga_tidak_memanggil_ulang(): void
    {
        config(['services.anilist_fallback' => false]);

        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('cari')->once()->andReturn(null);

        $api = app(AnimeApiService::class);
        $this->assertNull($api->cari('Frieren'));
        $this->assertNull($api->cari('Frieren'));
    }

    public function test_kegagalan_berjalan_di_cache_singkat(): void
    {
        config(['services.anilist_fallback' => false]);

        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('halaman')->once()->andReturn(null);

        $api = app(AnimeApiService::class);
        $this->assertNull($api->berjalan(24));
        $this->assertNull($api->berjalan(24));
    }
}
