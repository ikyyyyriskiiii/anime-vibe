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

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function dataDasar(array $override = []): array
    {
        return array_merge([
            'judul' => 'Frieren',
            'tahun' => 2023,
            'genre' => 'Adventure, Drama',
            'skor' => 9.2,
            'episode' => 28,
        ], $override);
    }

    public function test_index_menampilkan_katalog(): void
    {
        Anime::create($this->dataDasar());

        $this->get('/anime')->assertOk()->assertSee('Frieren');
    }

    public function test_admin_bisa_menambah_anime(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar())->assertRedirect('/anime');
        $this->assertDatabaseHas('anime', ['judul' => 'Frieren']);
    }

    public function test_validasi_judul_wajib(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', ['judul' => '', 'skor' => 99])
            ->assertSessionHasErrors(['judul', 'skor']);
    }

    public function test_admin_bisa_mengedit_dan_menghapus_anime(): void
    {
        $admin = $this->admin();
        $anime = Anime::create($this->dataDasar());

        $this->actingAs($admin)->get("/anime/{$anime->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/anime/{$anime->id}", $this->dataDasar(['judul' => 'Frieren S2']))
            ->assertRedirect('/anime');
        $this->assertDatabaseHas('anime', ['id' => $anime->id, 'judul' => 'Frieren S2']);

        $this->actingAs($admin)->delete("/anime/{$anime->id}")->assertRedirect('/anime');
        $this->assertDatabaseMissing('anime', ['id' => $anime->id]);
    }

    public function test_upload_poster_menyimpan_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar([
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ]))->assertRedirect('/anime');

        $anime = Anime::first();
        $this->assertStringContainsString('/storage/posters/', $anime->poster_url);
        Storage::disk('public')->assertExists('posters/' . basename(parse_url($anime->poster_url, PHP_URL_PATH)));
    }

    public function test_upload_poster_menolak_bukan_gambar(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar([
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
}
