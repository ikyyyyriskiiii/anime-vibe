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

        $this->get('/anivibe')->assertOk()->assertSee('Frieren');
    }

    public function test_admin_bisa_menambah_anime(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar())->assertRedirect('/anivibe');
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
            ->assertRedirect('/anivibe');
        $this->assertDatabaseHas('anime', ['id' => $anime->id, 'judul' => 'Frieren S2']);

        $this->actingAs($admin)->delete("/anime/{$anime->id}")->assertRedirect('/anivibe');
        $this->assertDatabaseMissing('anime', ['id' => $anime->id]);
    }

    public function test_upload_poster_menyimpan_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar([
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ]))->assertRedirect('/anivibe');

        $anime = Anime::first();
        $this->assertStringContainsString('/storage/posters/', $anime->poster_url);
        Storage::disk('public')->assertExists('posters/'.basename(parse_url($anime->poster_url, PHP_URL_PATH)));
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

    public function test_admin_bisa_simpan_dan_edit_kolom_metadata_baru(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataDasar([
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Madhouse',
        ]))->assertRedirect('/anivibe');

        $anime = Anime::first();
        $this->assertDatabaseHas('anime', [
            'id' => $anime->id,
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Madhouse',
        ]);

        $this->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee('TV')
            ->assertSee('SELESAI')
            ->assertSee('Madhouse');

        $this->actingAs($admin)->put("/anime/{$anime->id}", $this->dataDasar([
            'tipe' => 'Movie',
            'status_tayang' => 'Airing',
            'musim' => 'spring',
            'studio' => 'Bones',
        ]))->assertRedirect('/anivibe');

        $this->assertDatabaseHas('anime', [
            'id' => $anime->id,
            'tipe' => 'Movie',
            'status_tayang' => 'Airing',
            'musim' => 'spring',
            'studio' => 'Bones',
        ]);

        $this->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee('MOVIE')
            ->assertSee('SEDANG TAYANG')
            ->assertSee('Bones');
    }

    public function test_pemilik_bisa_edit_ulasan_dan_bukan_pemilik_ditolak(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $admin = $this->admin();
        $anime = Anime::create($this->dataDasar());
        $ulasan = $anime->ulasan()->create([
            'user_id' => $pemilik->id,
            'rating' => 7,
            'komentar' => 'Lumayan',
        ]);

        $this->actingAs($pemilik)->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee(route('ulasan.edit', $ulasan), false);

        $this->actingAs($lain)->get("/ulasan/{$ulasan->id}/edit")->assertForbidden();
        $this->actingAs($lain)->put("/ulasan/{$ulasan->id}", ['rating' => 1, 'komentar' => 'Ubah'])->assertForbidden();

        $this->actingAs($pemilik)->get("/ulasan/{$ulasan->id}/edit")->assertOk();
        $this->actingAs($pemilik)->put("/ulasan/{$ulasan->id}", [
            'rating' => 10,
            'komentar' => 'Ternyata sangat bagus!',
        ])->assertRedirect("/anime/{$anime->id}");

        $this->assertDatabaseHas('ulasan', [
            'id' => $ulasan->id,
            'rating' => 10,
            'komentar' => 'Ternyata sangat bagus!',
        ]);

        $this->actingAs($admin)->put("/ulasan/{$ulasan->id}", [
            'rating' => 9,
            'komentar' => 'Disunting admin',
        ])->assertRedirect("/anime/{$anime->id}");

        $this->assertDatabaseHas('ulasan', [
            'id' => $ulasan->id,
            'rating' => 9,
            'komentar' => 'Disunting admin',
        ]);
    }

    public function test_satu_ulasan_per_user_per_anime_dan_sanitasi_komentar(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create($this->dataDasar());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 9,
            'komentar' => '<b>Keren</b> sekali',
        ])->assertRedirect("/anime/{$anime->id}");

        $this->assertDatabaseHas('ulasan', [
            'anime_id' => $anime->id,
            'user_id' => $user->id,
            'komentar' => 'Keren sekali',
        ]);

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 5,
            'komentar' => 'Ulasan kedua',
        ])->assertRedirect("/anime/{$anime->id}")->assertSessionHas('error');

        $this->assertSame(1, $anime->ulasan()->where('user_id', $user->id)->count());
    }
}
