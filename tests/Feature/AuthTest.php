<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_bisa_register(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'user',
        ]);
    }

    public function test_register_validasi_email_duplikat_dan_password(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->from('/daftar')->post('/daftar', [
            'name' => 'Budi',
            'email' => 'ada@example.com',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertRedirect('/daftar')->assertSessionHasErrors(['email', 'password']);
    }

    public function test_pengguna_bisa_login_dan_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->post('/masuk', [
            'email' => 'login@example.com',
            'password' => 'secret123',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_salah_kredensial_ditolak(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->from('/masuk')->post('/masuk', [
            'email' => 'login@example.com',
            'password' => 'salah',
        ])->assertRedirect('/masuk')->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_login_saat_akses_halaman_terproteksi(): void
    {
        $this->get('/anime/create')->assertRedirect('/masuk');
    }

    public function test_halaman_auth_menampilkan_error_validasi_dan_split_layout(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('auth-screen', false)->assertSee('auth-visual', false);

        $this->followingRedirects()->from('/daftar')->post('/daftar', [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertSee('Nama wajib diisi.')->assertSee('Format email tidak valid.');
    }

    public function test_halaman_login_menampilkan_pesan_kredensial_salah(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->followingRedirects()->from('/masuk')->post('/masuk', [
            'email' => 'login@example.com',
            'password' => 'salah',
        ])->assertSee('Email atau kata sandi salah.');
    }
}
