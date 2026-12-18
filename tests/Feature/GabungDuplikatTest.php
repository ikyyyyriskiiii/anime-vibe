<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\UserAnime;
use App\Services\AnimeApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GabungDuplikatTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_gabung_duplikat_memindahkan_relasi_dan_mengisi_kolom_kosong(): void
    {
        $user = User::factory()->create();
        $user2 = User::factory()->create();

        $keeper = Anime::create([
            'mal_id' => 5114,
            'judul' => 'Fullmetal Alchemist: Brotherhood',
            'judul_alternatif' => 'Hagane no Renkinjutsushi: Fullmetal Alchemist',
            'tahun' => 2009,
            'episode' => 64,
            'skor' => 9.1,
        ]);
        $dup = Anime::create([
            'mal_id' => null,
            'judul' => 'Hagane no Renkinjutsushi: FULLMETAL ALCHEMIST',
            'judul_alternatif' => 'Fullmetal Alchemist: Brotherhood',
            'tahun' => 2009,
            'episode' => 64,
            'skor' => 9.0,
            'trailer_youtube_id' => 'abc123',
            'sinopsis' => 'Sinopsis dari baris duplikat',
        ]);

        UserAnime::create([
            'user_id' => $user->id,
            'anime_id' => $dup->id,
            'status' => 'Selesai',
            'episode_ditonton' => 64,
            'skor' => 9.5,
            'favorit' => true,
        ]);
        UserAnime::create([
            'user_id' => $user2->id,
            'anime_id' => $dup->id,
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 10,
        ]);
        Ulasan::create([
            'anime_id' => $dup->id,
            'user_id' => $user->id,
            'rating' => 9,
            'komentar' => 'Bagus',
        ]);

        $this->artisan('anime:gabung-duplikat')->assertSuccessful();

        $this->assertDatabaseMissing('anime', ['id' => $dup->id]);
        $this->assertDatabaseHas('anime', [
            'id' => $keeper->id,
            'mal_id' => 5114,
            'trailer_youtube_id' => 'abc123',
            'sinopsis' => 'Sinopsis dari baris duplikat',
            'skor' => 9.1,
        ]);
        $this->assertDatabaseHas('user_anime', [
            'user_id' => $user->id,
            'anime_id' => $keeper->id,
            'status' => 'Selesai',
            'skor' => 9.5,
        ]);
        $this->assertDatabaseHas('user_anime', [
            'user_id' => $user2->id,
            'anime_id' => $keeper->id,
            'episode_ditonton' => 10,
        ]);
        $this->assertDatabaseHas('ulasan', ['anime_id' => $keeper->id, 'user_id' => $user->id]);
        $this->assertDatabaseCount('ulasan', 1);
    }

    public function test_command_tidak_menggabung_anime_dengan_tahun_berbeda(): void
    {
        $a = Anime::create(['judul' => 'Dororo', 'judul_alternatif' => 'Dororo', 'tahun' => 1969, 'episode' => 26]);
        $b = Anime::create(['judul' => 'Dororo', 'judul_alternatif' => 'Dororo', 'tahun' => 2019, 'episode' => 24]);

        $this->artisan('anime:gabung-duplikat')->assertSuccessful();

        $this->assertDatabaseHas('anime', ['id' => $a->id]);
        $this->assertDatabaseHas('anime', ['id' => $b->id]);
    }

    public function test_dry_run_tidak_mengubah_database(): void
    {
        $keeper = Anime::create([
            'mal_id' => 20,
            'judul' => 'NARUTO',
            'judul_alternatif' => 'Naruto',
            'tahun' => 2002,
            'episode' => 220,
        ]);
        $dup = Anime::create([
            'judul' => 'NARUTO',
            'judul_alternatif' => 'Naruto',
            'tahun' => 2002,
            'episode' => 220,
        ]);

        $this->artisan('anime:gabung-duplikat', ['--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseHas('anime', ['id' => $dup->id]);
        $this->assertDatabaseCount('anime', 2);
    }

    public function test_simpan_katalog_mengisi_mal_id_di_baris_kembar_bukan_membuat_baris_baru(): void
    {
        config(['services.auto_catalog' => true]);

        $lama = Anime::create([
            'judul' => 'Hagane no Renkinjutsushi: Fullmetal Alchemist',
            'judul_alternatif' => 'Fullmetal Alchemist: Brotherhood',
            'tahun' => 2009,
            'episode' => 64,
        ]);

        $this->mock(AnimeApiService::class, function ($mock) {
            $mock->shouldReceive('cari')->once()->with('Fullmetal')->andReturn([[
                'mal_id' => 5114,
                'judul' => 'Fullmetal Alchemist: Brotherhood',
                'judul_alternatif' => 'Hagane no Renkinjutsushi: FULLMETAL ALCHEMIST',
                'tahun' => 2009,
                'skor' => 9.1,
                'episode' => 64,
                'genre' => 'Action, Adventure',
                'sinopsis' => 'Sinopsis',
                'poster_url' => 'https://example.test/poster.jpg',
                'trailer_youtube_id' => null,
            ]]);
        });

        $this->get('/anivibe?q=Fullmetal')->assertOk();

        $this->assertDatabaseCount('anime', 1);
        $this->assertDatabaseHas('anime', [
            'id' => $lama->id,
            'mal_id' => 5114,
            'judul' => 'Fullmetal Alchemist: Brotherhood',
        ]);
        $this->assertSame(5114, DB::table('anime')->where('id', $lama->id)->value('mal_id'));
    }
}
