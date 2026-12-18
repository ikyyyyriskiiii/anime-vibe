<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_bisa_buka_profil(): void
    {
        $this->get('/profil')->assertRedirect('/masuk');
    }

    public function test_user_bisa_ubah_nama_dan_kata_sandi(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        $this->actingAs($user)->get('/profil')->assertOk()->assertSee('Profil')->assertSee('Ganti Kata Sandi');

        $this->actingAs($user)->put('/profil', [
            'name' => 'Nama Baru',
            'password_lama' => 'rahasia123',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect()->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertTrue(Hash::check('sandibaru123', $user->password));
    }

    public function test_ganti_sandi_tolak_kata_sandi_lama_salah(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);
        $namaAwal = $user->name;

        $this->actingAs($user)->from('/profil')->put('/profil', [
            'name' => 'Nama Baru',
            'password_lama' => 'salah',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect('/profil')->assertSessionHasErrors('password_lama');

        $this->assertSame($namaAwal, $user->fresh()->name);
        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));
    }
}
