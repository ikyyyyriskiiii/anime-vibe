<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnimeCrudTest extends TestCase
{
    use RefreshDatabase;

    private function dataDasar(array $override = []): array
    {
        return array_merge([
            'judul' => 'Frieren',
            'status' => 'Sedang ditonton',
            'tahun' => 2023,
            'genre' => 'Adventure, Drama',
            'skor' => 9.2,
        ], $override);
    }

    public function test_index_menampilkan_koleksi(): void
    {
        Anime::create($this->dataDasar());

        $this->get('/anime')->assertOk()->assertSee('Frieren');
    }

    public function test_user_bisa_menambah_anime(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/anime', $this->dataDasar())->assertRedirect('/anime');
        $this->assertDatabaseHas('anime', ['judul' => 'Frieren', 'user_id' => $user->id]);
    }

    public function test_validasi_judul_dan_status_wajib(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/anime', ['judul' => '', 'status' => 'Salah'])
            ->assertSessionHasErrors(['judul', 'status']);
    }

    public function test_user_bisa_mengedit_dan_menghapus_anime(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create($this->dataDasar(['user_id' => $user->id]));

        $this->actingAs($user)->get("/anime/{$anime->id}/edit")->assertOk();
        $this->actingAs($user)->put("/anime/{$anime->id}", $this->dataDasar(['judul' => 'Frieren S2']))
            ->assertRedirect('/anime');
        $this->assertDatabaseHas('anime', ['id' => $anime->id, 'judul' => 'Frieren S2']);

        $this->actingAs($user)->delete("/anime/{$anime->id}")->assertRedirect('/anime');
        $this->assertDatabaseMissing('anime', ['id' => $anime->id]);
    }

    public function test_user_tidak_bisa_menghapus_anime_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $anime = Anime::create($this->dataDasar(['user_id' => $pemilik->id]));

        $this->actingAs($lain)->delete("/anime/{$anime->id}")->assertForbidden();
        $this->assertDatabaseHas('anime', ['id' => $anime->id]);
    }

    public function test_upload_poster_menyimpan_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/anime', $this->dataDasar([
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ]))->assertRedirect('/anime');

        $anime = Anime::first();
        $this->assertStringContainsString('/storage/posters/', $anime->poster_url);
        Storage::disk('public')->assertExists('posters/' . basename(parse_url($anime->poster_url, PHP_URL_PATH)));
    }

    public function test_upload_poster_menolak_bukan_gambar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/anime', $this->dataDasar([
            'poster_file' => UploadedFile::fake()->create('dokumen.pdf', 100),
        ]))->assertSessionHasErrors('poster_file');
    }

    public function test_user_bisa_menulis_ulasan_dengan_foto(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $anime = Anime::create($this->dataDasar());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 9,
            'komentar' => 'Mantap',
            'foto_hasil' => UploadedFile::fake()->image('hasil.png'),
        ])->assertRedirect("/anime/{$anime->id}");

        $this->assertDatabaseHas('ulasan', [
            'anime_id' => $anime->id,
            'user_id' => $user->id,
            'rating' => 9,
        ]);
        $ulasan = $anime->ulasan()->first();
        Storage::disk('public')->assertExists($ulasan->foto_hasil);
    }

    public function test_ulasan_validasi_rating(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create($this->dataDasar());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", ['rating' => 99])
            ->assertSessionHasErrors('rating');
    }

    public function test_detail_anime_menampilkan_ulasan(): void
    {
        $user = User::factory()->create(['name' => 'Sinta']);
        $anime = Anime::create($this->dataDasar());
        $anime->ulasan()->create(['user_id' => $user->id, 'rating' => 8, 'komentar' => 'Seru banget']);

        $this->get("/anime/{$anime->id}")->assertOk()->assertSee('Seru banget')->assertSee('Sinta');
    }

    public function test_statistik_dan_saran_dapat_diakses(): void
    {
        Anime::create($this->dataDasar());

        $this->get('/anime/statistik')->assertOk();
        $this->get('/anime/saran')->assertOk()->assertSee('saran-acuan');
        $this->getJson('/anime/saran/data?limit=3&lokal=1')->assertOk()->assertJsonStructure(['mode', 'acuan', 'saran']);
    }
}
