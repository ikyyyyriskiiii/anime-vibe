<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_hapus_anime_menghapus_file_poster(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/anime', [
            'judul' => 'Frieren',
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ])->assertRedirect('/anivibe');

        $anime = Anime::first();
        $path = 'posters/' . basename(parse_url($anime->poster_url, PHP_URL_PATH));
        Storage::disk('public')->assertExists($path);

        $this->actingAs($admin)->delete("/anime/{$anime->id}")->assertRedirect('/anivibe');

        Storage::disk('public')->assertMissing($path);
    }

    public function test_cache_genre_diperbarui_setelah_tambah_dan_edit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Cache::put('anime.genres', ['Action'], 600);

        $this->actingAs($admin)->post('/anime', [
            'judul' => 'Baru',
            'genre' => 'Mecha',
        ])->assertRedirect('/anivibe');

        $this->assertNull(Cache::get('anime.genres'));

        Cache::put('anime.genres', ['Action'], 600);
        $anime = Anime::where('judul', 'Baru')->first();

        $this->actingAs($admin)->put("/anime/{$anime->id}", [
            'judul' => 'Baru',
            'genre' => 'Slice of Life',
        ])->assertRedirect('/anivibe');

        $this->assertNull(Cache::get('anime.genres'));
    }

    public function test_phpunit_memakai_cache_array(): void
    {
        $this->assertSame('array', config('cache.default'));
    }
}
