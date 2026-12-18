<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadBerkasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function dataAnime(array $override = []): array
    {
        return array_merge([
            'judul' => 'Frieren',
            'tahun' => 2023,
            'genre' => 'Adventure',
            'skor' => 9.2,
            'episode' => 28,
        ], $override);
    }

    private function pathPoster(Anime $anime): string
    {
        return 'posters/'.basename((string) parse_url((string) $anime->poster_url, PHP_URL_PATH));
    }

    public function test_poster_disimpan_dengan_nama_acak_di_disk_public(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('poster asli saya.jpg'),
        ]))->assertRedirect('/anivibe');

        $anime = Anime::firstOrFail();
        $path = $this->pathPoster($anime);

        Storage::disk('public')->assertExists($path);
        $this->assertSame(asset('storage/'.$path), $anime->poster_url);
        $this->assertNotSame('poster asli saya.jpg', basename($path));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40}\.jpg$/', basename($path));
        $this->assertSame(['posters/'.basename($path)], Storage::disk('public')->allFiles('posters'));
    }

    public function test_poster_webp_diterima(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('poster.webp'),
        ]))->assertRedirect('/anivibe');

        $this->assertStringEndsWith('.webp', (string) Anime::firstOrFail()->poster_url);
    }

    public function test_poster_terlalu_besar_ditolak_tanpa_menyimpan_file(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ]))->assertSessionHasErrors('poster_file');

        $this->assertDatabaseCount('anime', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_poster_kosong_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->create('kosong.jpg', 0, 'image/jpeg'),
        ]))->assertSessionHasErrors('poster_file');

        $this->assertDatabaseCount('anime', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_ganti_poster_menyimpan_file_baru_dan_menghapus_file_lama(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('lama.jpg'),
        ]))->assertRedirect('/anivibe');

        $anime = Anime::firstOrFail();
        $pathLama = $this->pathPoster($anime);

        $this->actingAs($admin)->put("/anime/{$anime->id}", $this->dataAnime([
            'judul' => 'Frieren S2',
            'poster_file' => UploadedFile::fake()->image('baru.png'),
        ]))->assertRedirect('/anivibe');

        $anime->refresh();
        $pathBaru = $this->pathPoster($anime);

        $this->assertNotSame($pathLama, $pathBaru);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($pathBaru);
        $this->assertSame([$pathBaru], Storage::disk('public')->allFiles('posters'));
    }

    public function test_ganti_poster_tidak_menghapus_url_remote(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $anime = Anime::create($this->dataAnime([
            'poster_url' => 'https://cdn.example.com/luar/poster.jpg',
        ]));

        $this->actingAs($admin)->put("/anime/{$anime->id}", $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('baru.jpg'),
        ]))->assertRedirect('/anivibe');

        $anime->refresh();
        $pathBaru = $this->pathPoster($anime);

        $this->assertStringContainsString('/storage/posters/', $anime->poster_url);
        Storage::disk('public')->assertExists($pathBaru);
        $this->assertSame([$pathBaru], Storage::disk('public')->allFiles());
    }

    public function test_hapus_anime_dengan_url_remote_tidak_menyentuh_disk(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $anime = Anime::create($this->dataAnime([
            'poster_url' => 'https://cdn.example.com/luar/poster.jpg',
        ]));

        $this->actingAs($admin)->delete("/anime/{$anime->id}")->assertRedirect('/anivibe');

        $this->assertDatabaseMissing('anime', ['id' => $anime->id]);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_tamu_dan_user_biasa_tidak_bisa_upload_poster(): void
    {
        Storage::fake('public');

        $this->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ]))->assertRedirect('/masuk');

        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->post('/anime', $this->dataAnime([
            'poster_file' => UploadedFile::fake()->image('poster.jpg'),
        ]))->assertForbidden();

        $this->assertDatabaseCount('anime', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_ganti_foto_ulasan_menyimpan_file_baru_dan_menghapus_file_lama(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $anime = Anime::create($this->dataAnime());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 8,
            'komentar' => 'Mantap',
            'foto_hasil' => UploadedFile::fake()->image('foto lama.png'),
        ])->assertRedirect("/anime/{$anime->id}");

        $ulasan = Ulasan::firstOrFail();
        $fotoLama = $ulasan->foto_hasil;
        $this->assertStringStartsWith('ulasan/', $fotoLama);
        Storage::disk('public')->assertExists($fotoLama);

        $this->actingAs($user)->put("/ulasan/{$ulasan->id}", [
            'rating' => 9,
            'komentar' => 'Lebih mantap',
            'foto_hasil' => UploadedFile::fake()->image('foto baru.jpg'),
        ])->assertRedirect("/anime/{$anime->id}");

        $ulasan->refresh();
        $fotoBaru = $ulasan->foto_hasil;

        $this->assertNotSame($fotoLama, $fotoBaru);
        $this->assertStringStartsWith('ulasan/', $fotoBaru);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($fotoBaru);
        $this->assertSame([$fotoBaru], Storage::disk('public')->allFiles('ulasan'));
    }

    public function test_foto_ulasan_terlalu_besar_dan_tipe_salah_ditolak(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $anime = Anime::create($this->dataAnime());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 7,
            'foto_hasil' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ])->assertSessionHasErrors('foto_hasil');

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 7,
            'foto_hasil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('foto_hasil');

        $this->assertDatabaseCount('ulasan', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_hapus_ulasan_menghapus_foto(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $anime = Anime::create($this->dataAnime());

        $this->actingAs($user)->post("/anime/{$anime->id}/ulasan", [
            'rating' => 8,
            'foto_hasil' => UploadedFile::fake()->image('hasil.jpg'),
        ])->assertRedirect("/anime/{$anime->id}");

        $ulasan = Ulasan::firstOrFail();
        $foto = $ulasan->foto_hasil;
        Storage::disk('public')->assertExists($foto);

        $this->actingAs($user)->delete("/ulasan/{$ulasan->id}")
            ->assertRedirect("/anime/{$anime->id}");

        $this->assertDatabaseMissing('ulasan', ['id' => $ulasan->id]);
        Storage::disk('public')->assertMissing($foto);
    }
}
