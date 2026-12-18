<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_anime_index_mengembalikan_200_dan_data(): void
    {
        Anime::create(['judul' => 'Cowboy Bebop', 'genre' => 'Action']);

        $this->getJson('/api/anime')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonFragment(['judul' => 'Cowboy Bebop']);
    }

    public function test_api_anime_show_mengembalikan_200(): void
    {
        $anime = Anime::create(['judul' => 'Frieren']);

        $this->getJson("/api/anime/{$anime->id}")
            ->assertOk()
            ->assertJsonPath('data.judul', 'Frieren');
    }

    public function test_api_anime_show_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->getJson('/api/anime/999999')
            ->assertNotFound()
            ->assertJson(['message' => 'Anime tidak ditemukan.']);
    }

    public function test_api_anime_show_id_bukan_angka_mengembalikan_404(): void
    {
        $this->getJson('/api/anime/bukan-angka')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_api_anime_filter_pencarian(): void
    {
        Anime::create(['judul' => 'One Piece', 'genre' => 'Action']);
        Anime::create(['judul' => 'Naruto', 'genre' => 'Action']);

        $this->getJson('/api/anime?q=One')
            ->assertOk()
            ->assertJsonFragment(['judul' => 'One Piece'])
            ->assertJsonMissing(['judul' => 'Naruto']);
    }

    public function test_api_anime_filter_genre(): void
    {
        Anime::create(['judul' => 'One Piece', 'genre' => 'Action, Adventure']);
        Anime::create(['judul' => 'K-On!', 'genre' => 'Music, Slice of Life']);

        $this->getJson('/api/anime?genre=Music')
            ->assertOk()
            ->assertJsonFragment(['judul' => 'K-On!'])
            ->assertJsonMissing(['judul' => 'One Piece']);
    }

    public function test_api_anime_filter_tipe_dan_tahun(): void
    {
        Anime::create(['judul' => 'Frieren', 'tipe' => 'TV', 'tahun' => 2023]);
        Anime::create(['judul' => 'Suzume', 'tipe' => 'Movie', 'tahun' => 2023]);
        Anime::create(['judul' => 'Naruto', 'tipe' => 'TV', 'tahun' => 2002]);

        $this->getJson('/api/anime?tipe=TV&tahun=2023')
            ->assertOk()
            ->assertJsonFragment(['judul' => 'Frieren'])
            ->assertJsonMissing(['judul' => 'Suzume'])
            ->assertJsonMissing(['judul' => 'Naruto']);
    }

    public function test_api_anime_filter_status_tayang(): void
    {
        Anime::create(['judul' => 'Frieren', 'status_tayang' => 'Finished']);
        Anime::create(['judul' => 'One Piece', 'status_tayang' => 'Airing']);

        $this->getJson('/api/anime?status_tayang=Airing')
            ->assertOk()
            ->assertJsonFragment(['judul' => 'One Piece'])
            ->assertJsonMissing(['judul' => 'Frieren']);
    }

    public function test_api_anime_hasil_kosong_tetap_200_dengan_data_array_kosong(): void
    {
        $this->getJson('/api/anime?q=tidak-ada-yang-cocok')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_api_anime_pagination_meta_dan_links(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Anime::create(['judul' => sprintf('Anime %02d', $i)]);
        }

        $response = $this->getJson('/api/anime?per_page=10&page=2');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25);

        $links = $response->json('links');
        $this->assertStringContainsString('per_page=10', $links['first']);
        $this->assertStringContainsString('page=1', $links['prev']);
        $this->assertStringContainsString('page=3', $links['next']);
        $this->assertStringContainsString('page=3', $links['last']);
    }

    public function test_api_anime_per_page_dibatasi_1_sampai_100_dan_non_angka_pakai_default(): void
    {
        Anime::create(['judul' => 'Solo Leveling']);

        $this->getJson('/api/anime?per_page=999')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);

        $this->getJson('/api/anime?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);

        $this->getJson('/api/anime?per_page=abc')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 20);
    }

    public function test_api_anime_index_tidak_memuat_ulasan_dan_tidak_membocorkan_data_sensitif(): void
    {
        $user = User::factory()->create([
            'name' => 'Pengulas',
            'email' => 'rahasia-api@contoh.test',
        ]);
        $anime = Anime::create(['judul' => 'Dungeon Meshi', 'genre' => 'Fantasy']);
        $anime->ulasan()->create([
            'user_id' => $user->id,
            'rating' => 9,
            'komentar' => 'Enak sekali',
            'foto_hasil' => 'ulasan/contoh.jpg',
        ]);

        $response = $this->getJson('/api/anime');

        $response->assertOk()
            ->assertJsonMissingPath('data.0.ulasan')
            ->assertJsonMissingPath('data.0.user');

        $body = $response->getContent();
        $this->assertStringNotContainsString('rahasia-api@contoh.test', $body);
        $this->assertStringNotContainsString('"password"', $body);
        $this->assertStringNotContainsString('remember_token', $body);
        $this->assertStringNotContainsString('"user_id"', $body);
    }

    public function test_api_anime_show_memuat_ulasan_tanpa_field_sensitif(): void
    {
        $user = User::factory()->create([
            'name' => 'Sinta',
            'email' => 'sinta-api@contoh.test',
        ]);
        $anime = Anime::create(['judul' => 'Frieren', 'genre' => 'Adventure']);
        $anime->ulasan()->create([
            'user_id' => $user->id,
            'rating' => 10,
            'komentar' => 'Luar biasa',
            'foto_hasil' => 'ulasan/hasil.png',
        ]);

        $response = $this->getJson("/api/anime/{$anime->id}");

        $response->assertOk()
            ->assertJsonPath('data.ulasan.0.rating', 10)
            ->assertJsonPath('data.ulasan.0.komentar', 'Luar biasa')
            ->assertJsonPath('data.ulasan.0.pengguna', 'Sinta')
            ->assertJsonPath('data.ulasan.0.foto_hasil_url', url('/storage/ulasan/hasil.png'));

        $body = $response->getContent();
        $this->assertStringNotContainsString('sinta-api@contoh.test', $body);
        $this->assertStringNotContainsString('"password"', $body);
        $this->assertStringNotContainsString('remember_token', $body);
        $this->assertStringNotContainsString('"user_id"', $body);
    }

    public function test_api_anime_dibatasi_60_permintaan_per_menit(): void
    {
        Anime::create(['judul' => 'Batas Laju']);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/anime')->assertOk();
        }

        $this->getJson('/api/anime')
            ->assertStatus(429)
            ->assertJsonStructure(['message'])
            ->assertHeader('Retry-After');
    }
}
