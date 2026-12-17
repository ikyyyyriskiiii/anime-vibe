<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Services\AniListService;
use App\Services\AnimeApiService;
use App\Services\JikanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JikanTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalisasi_data_jikan_memeta_field_dengan_benar(): void
    {
        $svc = new JikanService();

        $row = $svc->normalisasi([
            'mal_id' => 52991,
            'title' => 'Sousou no Frieren',
            'title_english' => "Frieren: Beyond Journey's End",
            'year' => 2023,
            'score' => 9.29,
            'episodes' => 28,
            'genres' => [['name' => 'Adventure'], ['name' => 'Drama'], ['name' => 'Fantasy']],
            'synopsis' => 'Penyihir elf Frieren...',
            'images' => ['jpg' => ['large_image_url' => 'https://cdn.myanimelist.net/images/anime/1015/138006l.jpg']],
            'trailer' => ['youtube_id' => 'o8qC1KpQ4gM'],
        ]);

        $this->assertSame(52991, $row['mal_id']);
        $this->assertSame('Sousou no Frieren', $row['judul']);
        $this->assertSame("Frieren: Beyond Journey's End", $row['judul_alternatif']);
        $this->assertSame(2023, $row['tahun']);
        $this->assertEquals(9.29, $row['skor']);
        $this->assertSame(28, $row['episode']);
        $this->assertSame('Adventure, Drama, Fantasy', $row['genre']);
        $this->assertSame('https://cdn.myanimelist.net/images/anime/1015/138006l.jpg', $row['poster_url']);
        $this->assertSame('o8qC1KpQ4gM', $row['trailer_youtube_id']);
    }

    public function test_normalisasi_menolak_item_tanpa_mal_id_atau_judul(): void
    {
        $svc = new JikanService();

        $this->assertNull($svc->normalisasi(['title' => 'Tanpa ID']));
        $this->assertNull($svc->normalisasi(['mal_id' => 5]));
    }

    public function test_normalisasi_menolak_genre_hentai_dan_ecchi(): void
    {
        $jikan = new JikanService();
        foreach (['Hentai', 'Ecchi'] as $genre) {
            $this->assertNull($jikan->normalisasi([
                'mal_id' => 1,
                'title' => 'Contoh',
                'genres' => [['name' => $genre]],
            ]));
        }

        $anilist = new AniListService();
        foreach (['Hentai', 'Ecchi'] as $genre) {
            $this->assertNull($anilist->normalisasi([
                'idMal' => 1,
                'title' => ['romaji' => 'Contoh'],
                'genres' => [$genre],
            ]));
        }
    }

    public function test_cari_jikan_mengembalikan_pesan_ramah_saat_api_gagal(): void
    {
        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->andReturn(null);
        });

        $this->actingAs($this->makeUser())
            ->getJson('/anime/cari-jikan?q=Frieren')
            ->assertStatus(502)
            ->assertJsonStructure(['error']);
    }

    public function test_cari_jikan_mengembalikan_hasil_dan_menyimpan_ke_database(): void
    {
        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->andReturn([[
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'judul_alternatif' => "Frieren: Beyond Journey's End",
                'tahun' => 2023,
                'skor' => 9.29,
                'episode' => 28,
                'genre' => 'Adventure, Drama, Fantasy',
                'sinopsis' => 'Sinopsis',
                'poster_url' => 'https://cdn.myanimelist.net/images/anime/1015/138006l.jpg',
                'trailer_youtube_id' => 'o8qC1KpQ4gM',
            ]]);
        });

        $user = $this->makeUser();

        $this->actingAs($user)
            ->getJson('/anime/cari-jikan?q=Frieren')
            ->assertOk()
            ->assertJsonPath('results.0.judul', 'Sousou no Frieren');

        $this->actingAs($user)
            ->postJson('/anime/import-jikan', ['items' => [[
                'mal_id' => 52991,
                'judul' => 'Sousou no Frieren',
                'tahun' => 2023,
                'skor' => 9.29,
                'episode' => 28,
                'genre' => 'Adventure, Drama, Fantasy',
            ]]])
            ->assertOk()
            ->assertJson(['tersimpan' => 1, 'dilewati' => 0]);

        $this->assertDatabaseHas('anime', ['mal_id' => 52991, 'judul' => 'Sousou no Frieren']);
    }

    public function test_cadangan_anilist_dipakai_saat_jikan_gagal(): void
    {
        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('cari')->once()->andReturn(null);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldReceive('cari')->once()->andReturn([[
            'mal_id' => 154587,
            'judul' => 'Sousou no Frieren',
            'tahun' => 2023,
        ]]);

        $hasil = app(AnimeApiService::class)->cari('Frieren');

        $this->assertCount(1, $hasil);
        $this->assertSame('Sousou no Frieren', $hasil[0]['judul']);
    }

    public function test_jikan_utama_tidak_memanggil_anilist_saat_berhasil(): void
    {
        $jikan = $this->mock(JikanService::class);
        $jikan->shouldReceive('cari')->once()->andReturn([[
            'mal_id' => 52991,
            'judul' => 'Sousou no Frieren',
        ]]);

        $anilist = $this->mock(AniListService::class);
        $anilist->shouldNotReceive('cari');

        $hasil = app(AnimeApiService::class)->cari('Frieren');

        $this->assertSame(52991, $hasil[0]['mal_id']);
    }

    public function test_normalisasi_anilist_memetakan_field_ke_bentuk_jikan(): void
    {
        $svc = new AniListService();

        $row = $svc->normalisasi([
            'idMal' => 154587,
            'title' => ['romaji' => 'Sousou no Frieren', 'english' => 'Frieren: Beyond Journey\'s End'],
            'seasonYear' => 2023,
            'averageScore' => 92,
            'episodes' => 28,
            'genres' => ['Adventure', 'Drama'],
            'description' => 'Elf mage Frieren.<br>After the quest...',
            'coverImage' => ['extraLarge' => 'https://s4.anilist.co/file/anilistcdn/media/anime/cover/large/bx154587-qQTzS0hFqTGg.jpg'],
            'trailer' => ['id' => 'o8qC1KpQ4gM', 'site' => 'youtube'],
        ]);

        $this->assertSame(154587, $row['mal_id']);
        $this->assertSame('Sousou no Frieren', $row['judul']);
        $this->assertSame(2023, $row['tahun']);
        $this->assertEquals(9.2, $row['skor']);
        $this->assertSame(28, $row['episode']);
        $this->assertSame('Adventure, Drama', $row['genre']);
        $this->assertStringContainsString("\n", $row['sinopsis']);
        $this->assertStringNotContainsString('<br', $row['sinopsis']);
    }

    public function test_normalisasi_anilist_menolak_item_tanpa_judul(): void
    {
        $svc = new AniListService();

        $this->assertNull($svc->normalisasi(['idMal' => 1, 'title' => []]));
    }

    private function makeUser(): \App\Models\User
    {
        return \App\Models\User::create([
            'name' => 'Pengguna Jikan',
            'email' => 'jikan@example.test',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);
    }
}
