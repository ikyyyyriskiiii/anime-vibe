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

    public function test_segarkan_mencocokkan_via_mal_id_dan_tidak_menimpa_poster_lokal(): void
    {
        $anime = Anime::create([
            'judul' => 'Sousou no Frieren',
            'mal_id' => 52991,
            'tahun' => 2023,
            'skor' => 8.0,
            'episode' => 12,
            'poster_url' => 'poster/lokal.jpg',
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanTahun')->once()->with(2023, 1)->andReturn([
            [
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'tahun' => 2023,
                'skor' => 9.29,
                'episode' => 28,
                'status_tayang' => 'Finished',
                'studio' => 'Madhouse',
                'trailer_youtube_id' => 'abc123',
                'poster_url' => 'https://example.test/p.jpg',
            ],
        ]);
        $anilist->shouldReceive('halamanTahun')->andReturn([]);

        $this->artisan('anime:segarkan', [
            '--sleep' => 0,
            '--tahun-dari' => 2023,
            '--tahun-sampai' => 2023,
        ])->assertExitCode(0);

        $anime->refresh();
        $this->assertSame(9.29, $anime->skor);
        $this->assertSame(28, $anime->episode);
        $this->assertSame('Finished', $anime->status_tayang);
        $this->assertSame('Madhouse', $anime->studio);
        $this->assertSame('abc123', $anime->trailer_youtube_id);
        $this->assertSame('poster/lokal.jpg', $anime->poster_url);
    }

    public function test_segarkan_mengisi_mal_id_yang_kosong_lewat_kecocokan_judul(): void
    {
        $anime = Anime::create([
            'judul' => 'Sousou no Frieren',
            'tahun' => 2023,
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanTahun')->once()->with(2023, 1)->andReturn([[
            'mal_id' => 52991,
            'judul' => 'Sousou no Frieren',
            'tahun' => 2023,
            'tipe' => 'TV',
        ]]);
        $anilist->shouldReceive('halamanTahun')->andReturn([]);

        $this->artisan('anime:segarkan', [
            '--sleep' => 0,
            '--tahun-dari' => 2023,
            '--tahun-sampai' => 2023,
        ])->assertExitCode(0);

        $anime->refresh();
        $this->assertSame(52991, $anime->mal_id);
        $this->assertSame('TV', $anime->tipe);
    }

    public function test_segarkan_dry_run_tidak_menyimpan_perubahan(): void
    {
        $anime = Anime::create([
            'judul' => 'Uji Dry Run',
            'mal_id' => 1,
            'tahun' => 2023,
            'skor' => 7.0,
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanTahun')->once()->andReturn([[
            'mal_id' => 1,
            'judul' => 'Uji Dry Run',
            'tahun' => 2023,
            'skor' => 9.0,
        ]]);
        $anilist->shouldReceive('halamanTahun')->andReturn([]);

        $this->artisan('anime:segarkan', [
            '--sleep' => 0,
            '--tahun-dari' => 2023,
            '--tahun-sampai' => 2023,
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertSame(7.0, (float) $anime->fresh()->skor);
    }

    public function test_normalisasi_anilist_hanya_menyimpan_id_youtube_yang_valid(): void
    {
        $anilist = app(AniListService::class);

        $urlPlaylist = $anilist->normalisasi([
            'idMal' => 1,
            'title' => ['romaji' => 'Uji Playlist'],
            'trailer' => ['site' => 'youtube', 'id' => 'https://www.youtube.com/watch?v=JD83zaNV4ug&list=PLiU&index=1'],
        ]);
        $this->assertSame('JD83zaNV4ug', $urlPlaylist['trailer_youtube_id']);

        $idValid = $anilist->normalisasi([
            'idMal' => 2,
            'title' => ['romaji' => 'Uji Valid'],
            'trailer' => ['site' => 'youtube', 'id' => 'o8qC1KpQ4gM'],
        ]);
        $this->assertSame('o8qC1KpQ4gM', $idValid['trailer_youtube_id']);

        $bukanYoutube = $anilist->normalisasi([
            'idMal' => 3,
            'title' => ['romaji' => 'Uji Lain'],
            'trailer' => ['site' => 'dailymotion', 'id' => 'x8abc123'],
        ]);
        $this->assertNull($bukanYoutube['trailer_youtube_id']);
    }

    public function test_segarkan_tidak_mencocokkan_judul_kembar_tanpa_tahun_sama(): void
    {
        $anime = Anime::create([
            'judul' => 'Uji Kembar',
            'tahun' => 2001,
            'skor' => 5.0,
        ]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('halamanTahun')->once()->andReturn([[
            'mal_id' => 999,
            'judul' => 'Uji Kembar',
            'tahun' => 2023,
            'skor' => 9.0,
        ]]);
        $anilist->shouldReceive('halamanTahun')->andReturn([]);

        $this->artisan('anime:segarkan', [
            '--sleep' => 0,
            '--tahun-dari' => 2023,
            '--tahun-sampai' => 2023,
        ])->assertExitCode(0);

        $anime->refresh();
        $this->assertNull($anime->mal_id);
        $this->assertSame(5.0, (float) $anime->skor);
    }
}
