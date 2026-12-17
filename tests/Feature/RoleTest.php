<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_membuka_halaman_pengguna(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
    }

    public function test_user_biasa_mendapat_403_di_halaman_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/pengguna')->assertForbidden();
    }

    public function test_user_tidak_bisa_mengubah_rak_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $rak = Rak::create(['user_id' => $pemilik->id, 'nama_rak' => 'Rak Pemilik']);

        $this->actingAs($lain)->get("/rak/{$rak->id}/edit")->assertForbidden();
        $this->actingAs($lain)->put("/rak/{$rak->id}", ['nama_rak' => 'Diubah'])->assertForbidden();
        $this->assertDatabaseHas('rak', ['id' => $rak->id, 'nama_rak' => 'Rak Pemilik']);
    }

    public function test_user_biasa_tidak_bisa_edit_atau_hapus_anime_katalog(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $katalog = Anime::create(['judul' => 'Katalog Umum', 'status' => 'Belum ditonton']);

        $this->actingAs($user)->get("/anime/{$katalog->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/anime/{$katalog->id}", ['judul' => 'Diubah', 'status' => 'Selesai'])->assertForbidden();
        $this->actingAs($user)->delete("/anime/{$katalog->id}")->assertForbidden();
        $this->assertDatabaseHas('anime', ['id' => $katalog->id, 'judul' => 'Katalog Umum']);
    }

    public function test_admin_bisa_edit_dan_hapus_anime_katalog(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $katalog = Anime::create(['judul' => 'Katalog Umum', 'status' => 'Belum ditonton']);

        $this->actingAs($admin)->get("/anime/{$katalog->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/anime/{$katalog->id}")->assertRedirect('/anime');
        $this->assertDatabaseMissing('anime', ['id' => $katalog->id]);
    }

    public function test_user_biasa_tetap_bisa_favorit_dan_progres_anime_katalog(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $katalog = Anime::create(['judul' => 'Katalog Umum', 'status' => 'Belum ditonton', 'episode' => 12]);

        $this->actingAs($user)->postJson("/anime/{$katalog->id}/favorit")->assertOk()->assertJson(['favorit' => true]);
        $this->actingAs($user)->patchJson("/anime/{$katalog->id}/progres", ['episode_ditonton' => 12])
            ->assertOk()->assertJson(['status' => 'Selesai']);
    }

    public function test_user_bisa_mengelola_rak_sendiri(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/rak', ['nama_rak' => 'Rak Saya'])->assertRedirect('/rak');
        $this->assertDatabaseHas('rak', ['nama_rak' => 'Rak Saya', 'user_id' => $user->id]);
    }
}
