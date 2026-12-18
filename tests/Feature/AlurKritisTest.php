<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Models\UserAnime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * E2E alur kritis pengguna (task E-3): daftar -> tambah daftar -> progres ->
 * favorit -> tulis/edit/hapus ulasan -> hapus dari daftar -> keluar.
 */
class AlurKritisTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_kritis_pengguna_dari_daftar_sampai_keluar(): void
    {
        $anime = Anime::create([
            'judul' => 'Anime Alur Kritis',
            'tahun' => 2024,
            'tipe' => 'TV',
            'status_tayang' => 'Airing',
            'musim' => 'fall',
            'studio' => 'Studio Uji',
            'genre' => 'Action, Drama',
            'skor' => 8.5,
            'episode' => 12,
            'sinopsis' => 'Sinopsis alur kritis.',
        ]);

        // 1. Daftar akun baru
        $this->post('/daftar', [
            'name' => 'Pengguna Alur',
            'email' => 'alur@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
        ])->assertRedirect('/');
        $this->assertAuthenticated();

        // 2. Tambah ke Daftar Saya
        $this->post("/anime/{$anime->id}/tambah", [
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('user_anime', [
            'anime_id' => $anime->id,
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 1,
        ]);

        // 3. Update progres sampai tamat -> status otomatis Selesai
        $this->patchJson("/anime/{$anime->id}/progres", ['episode_ditonton' => 12])
            ->assertOk()
            ->assertJson(['status' => 'Selesai', 'episode_ditonton' => 12]);

        // 4. Tandai favorit
        $this->postJson("/anime/{$anime->id}/favorit")
            ->assertOk()
            ->assertJson(['favorit' => true]);

        // 5. Tulis ulasan
        $this->post("/anime/{$anime->id}/ulasan", [
            'rating' => 9,
            'komentar' => 'Ulasan pertama.',
        ])->assertRedirect();

        $ulasan = Ulasan::where('anime_id', $anime->id)->first();
        $this->assertNotNull($ulasan);
        $this->assertSame(9, $ulasan->rating);

        // 6. Edit ulasan
        $this->get("/ulasan/{$ulasan->id}/edit")->assertOk()->assertSee('Ulasan pertama.');
        $this->put("/ulasan/{$ulasan->id}", [
            'rating' => 8,
            'komentar' => 'Ulasan setelah diedit.',
        ])->assertRedirect();
        $this->assertDatabaseHas('ulasan', [
            'id' => $ulasan->id,
            'rating' => 8,
            'komentar' => 'Ulasan setelah diedit.',
        ]);

        // 7. Hapus ulasan
        $this->delete("/ulasan/{$ulasan->id}")->assertRedirect();
        $this->assertDatabaseMissing('ulasan', ['id' => $ulasan->id]);

        // 8. Hapus dari Daftar Saya
        $this->delete("/anime/{$anime->id}/daftar")->assertRedirect();
        $this->assertSame(0, UserAnime::where('anime_id', $anime->id)->count());

        // 9. Keluar dan halaman terproteksi kembali menolak tamu
        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/my-list')->assertRedirect('/masuk');
    }

    public function test_sitemap_xml_dan_robots_valid(): void
    {
        $res = $this->get('/sitemap.xml');

        $res->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false)
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.route('anime.index').'</loc>', false);

        $this->assertStringContainsString(
            'Sitemap:',
            file_get_contents(public_path('robots.txt'))
        );
    }
}
