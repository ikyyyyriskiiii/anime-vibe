<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_jikan_melewati_mal_id_yang_sudah_ada(): void
    {
        $user = User::factory()->create();
        Anime::create(['judul' => 'Sousou no Frieren', 'mal_id' => 52991, 'status' => 'Belum ditonton']);

        $this->actingAs($user)
            ->postJson('/anime/import-jikan', ['items' => [[
                'mal_id' => 52991,
                'judul' => 'Frieren: Beyond Journey\'s End',
                'tahun' => 2023,
            ]]])
            ->assertOk()
            ->assertJson(['tersimpan' => 0, 'dilewati' => 1]);

        $this->assertDatabaseCount('anime', 1);
    }

    public function test_user_tidak_bisa_memakai_rak_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $rak = Rak::create(['user_id' => $pemilik->id, 'nama_rak' => 'Rak Pemilik']);

        $this->actingAs($lain)
            ->post('/anime', [
                'judul' => 'Titipan',
                'status' => 'Belum ditonton',
                'rak_id' => $rak->id,
            ])
            ->assertSessionHasErrors('rak_id');

        $this->assertDatabaseMissing('anime', ['judul' => 'Titipan']);
    }

    public function test_user_bisa_memakai_rak_miliknya_sendiri(): void
    {
        $user = User::factory()->create();
        $rak = Rak::create(['user_id' => $user->id, 'nama_rak' => 'Rak Saya']);

        $this->actingAs($user)
            ->post('/anime', [
                'judul' => 'Frieren',
                'status' => 'Belum ditonton',
                'rak_id' => $rak->id,
            ])
            ->assertRedirect('/anime');

        $this->assertDatabaseHas('anime', ['judul' => 'Frieren', 'rak_id' => $rak->id]);
    }

    public function test_hapus_anime_menghapus_file_poster(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/anime', [
            'judul' => 'Frieren',
            'status' => 'Belum ditonton',
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ])->assertRedirect('/anime');

        $anime = Anime::first();
        $path = 'posters/' . basename(parse_url($anime->poster_url, PHP_URL_PATH));
        Storage::disk('public')->assertExists($path);

        $this->actingAs($user)->delete("/anime/{$anime->id}")->assertRedirect('/anime');

        Storage::disk('public')->assertMissing($path);
    }

    public function test_cache_genre_diperbarui_setelah_tambah_dan_edit(): void
    {
        $user = User::factory()->create();
        Cache::put('anime.genres', ['Action'], 600);

        $this->actingAs($user)->post('/anime', [
            'judul' => 'Baru',
            'status' => 'Belum ditonton',
            'genre' => 'Mecha',
        ])->assertRedirect('/anime');

        $this->assertNull(Cache::get('anime.genres'));

        Cache::put('anime.genres', ['Action'], 600);
        $anime = Anime::where('judul', 'Baru')->first();

        $this->actingAs($user)->put("/anime/{$anime->id}", [
            'judul' => 'Baru',
            'status' => 'Belum ditonton',
            'genre' => 'Slice of Life',
        ])->assertRedirect('/anime');

        $this->assertNull(Cache::get('anime.genres'));
    }

    public function test_phpunit_memakai_cache_array(): void
    {
        $this->assertSame('array', config('cache.default'));
    }
}
