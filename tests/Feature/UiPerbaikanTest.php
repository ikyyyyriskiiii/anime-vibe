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
}
