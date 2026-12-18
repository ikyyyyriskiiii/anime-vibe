<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use App\Models\UserAnime;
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

    public function test_user_biasa_tidak_bisa_edit_atau_hapus_anime(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $katalog = Anime::create(['judul' => 'Katalog Umum']);

        $this->actingAs($user)->get("/anime/{$katalog->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/anime/{$katalog->id}", ['judul' => 'Diubah'])->assertForbidden();
        $this->actingAs($user)->delete("/anime/{$katalog->id}")->assertForbidden();
        $this->assertDatabaseHas('anime', ['id' => $katalog->id, 'judul' => 'Katalog Umum']);
    }

    public function test_user_biasa_tidak_bisa_membuka_form_dan_menambah_anime(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/anime/create')->assertForbidden();
        $this->actingAs($user)->post('/anime', ['judul' => 'Titipan'])->assertForbidden();
        $this->assertDatabaseMissing('anime', ['judul' => 'Titipan']);
    }

    public function test_admin_bisa_membuka_form_tambah_anime(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/anime/create')->assertOk();
    }

    public function test_admin_bisa_edit_dan_hapus_anime(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $katalog = Anime::create(['judul' => 'Katalog Umum']);

        $this->actingAs($admin)->get("/anime/{$katalog->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/anime/{$katalog->id}")->assertRedirect('/anivibe');
        $this->assertDatabaseMissing('anime', ['id' => $katalog->id]);
    }

    public function test_user_biasa_bisa_favorit_dan_progres_lewat_my_list(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $katalog = Anime::create(['judul' => 'Katalog Umum', 'episode' => 12]);

        $this->actingAs($user)->postJson("/anime/{$katalog->id}/favorit")->assertOk()->assertJson(['favorit' => true]);
        $this->actingAs($user)->patchJson("/anime/{$katalog->id}/progres", ['episode_ditonton' => 12])
            ->assertOk()->assertJson(['status' => 'Selesai']);

        $this->assertDatabaseHas('user_anime', [
            'user_id' => $user->id,
            'anime_id' => $katalog->id,
            'favorit' => true,
            'status' => 'Selesai',
            'episode_ditonton' => 12,
        ]);
    }

    public function test_my_list_wajib_login(): void
    {
        $this->get('/my-list')->assertRedirect('/masuk');
    }

    public function test_my_list_hanya_menampilkan_entri_milik_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $animeA = Anime::create(['judul' => 'Daftar A', 'episode' => 12]);
        $animeB = Anime::create(['judul' => 'Daftar B', 'episode' => 12]);

        UserAnime::create(['user_id' => $a->id, 'anime_id' => $animeA->id, 'status' => 'Belum ditonton']);
        UserAnime::create(['user_id' => $b->id, 'anime_id' => $animeB->id, 'status' => 'Belum ditonton']);

        $this->actingAs($a)->get('/my-list')->assertOk()->assertSee('Daftar A')->assertDontSee('Daftar B');
    }
}
