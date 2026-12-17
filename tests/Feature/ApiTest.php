<?php

namespace Tests\Feature;

use App\Models\Anime;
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
            ->assertJson(['message' => 'No query results for model [App\\Models\\Anime] 999999']);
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
}
