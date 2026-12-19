<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiPerbaikanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_404_memakai_layout_anivibe(): void
    {
        $this->get('/tidak-ada-halaman')->assertStatus(404)->assertSee('Halaman tidak ditemukan');
    }

    public function test_aset_lokal_memakai_query_versi(): void
    {
        $this->get('/')->assertOk()->assertSee('css/app.css?v=', false);
    }

    public function test_catatan_tersimpan_lewat_modal_dan_tampil_di_detail(): void
    {
        $user = User::factory()->create();
        $anime = Anime::create(['judul' => 'Frieren', 'tahun' => 2023]);

        $this->actingAs($user)->post("/anime/{$anime->id}/tambah", [
            'status' => 'Sedang ditonton',
            'episode_ditonton' => 3,
            'catatan' => 'Tonton ulang arc awal',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_anime', [
            'user_id' => $user->id,
            'anime_id' => $anime->id,
            'catatan' => 'Tonton ulang arc awal',
        ]);

        $this->actingAs($user)->get("/anime/{$anime->id}")->assertOk()->assertSee('Tonton ulang arc awal');
    }

    public function test_katalog_menampilkan_judul_sesuai_filter_nav(): void
    {
        $tahunDepan = (int) date('Y') + 1;
        Anime::create(['judul' => 'Airing Show', 'status_tayang' => 'Airing', 'tahun' => $tahunDepan - 1, 'skor' => 9, 'musim' => 'fall']);
        Anime::create(['judul' => 'Upcoming Show', 'status_tayang' => null, 'tahun' => $tahunDepan, 'skor' => 8]);
        Anime::create(['judul' => 'Old Show', 'status_tayang' => null, 'tahun' => 2010, 'skor' => 7]);

        $this->get('/anivibe')->assertOk()->assertSee('Paling Populer')->assertSee('Old Show');

        $this->get('/anivibe?musim=fall')->assertOk()->assertSee('Musim')->assertSee('Anime musim Fall')->assertSee('Airing Show')->assertDontSee('Old Show');

        $this->get('/anivibe?status_tayang=Airing')->assertOk()->assertSee('Sedang Tayang')->assertSee('Airing Show')->assertDontSee('Upcoming Show');

        $this->get('/anivibe?status_tayang=Upcoming')->assertOk()->assertSee('Akan Datang')->assertSee('Upcoming Show')->assertDontSee('Airing Show')->assertDontSee('Old Show');
    }

    public function test_katalog_seasonal_dan_airing_urut_anime_terbaru(): void
    {
        $tahunIni = (int) date('Y');
        Anime::create(['judul' => 'Fall New', 'status_tayang' => 'Airing', 'tahun' => $tahunIni, 'musim' => 'fall', 'skor' => 5]);
        Anime::create(['judul' => 'Fall Lawas', 'status_tayang' => 'Airing', 'tahun' => $tahunIni - 6, 'musim' => 'fall', 'skor' => 9.5]);

        // Musim tanpa Tahun = musim berjalan tahun ini saja
        $this->get('/anivibe?musim=fall')->assertOk()->assertSee('Fall New')->assertDontSee('Fall Lawas');
        $this->get('/anivibe?musim=fall&tahun='.($tahunIni - 6))->assertOk()->assertSee('Fall Lawas');

        $this->get('/anivibe?status_tayang=Airing')->assertOk()->assertSeeInOrder(['Fall New', 'Fall Lawas']);
    }

    public function test_form_tambah_anime_memakai_dropdown_kustom_bukan_select_native(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/anime/create')
            ->assertOk()
            ->assertSee('container page-form', false)
            ->assertSee('data-field-dropdown="tipe"', false)
            ->assertSee('data-field-dropdown="status_tayang"', false)
            ->assertSee('data-field-dropdown="musim"', false)
            ->assertSee('field-select', false)
            ->assertSee('js/select-dropdown.js?v=', false)
            ->assertDontSee('<select', false);
    }
}
