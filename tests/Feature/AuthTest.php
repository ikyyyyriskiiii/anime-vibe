<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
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
            'terms' => '1',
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

    public function test_register_wajib_setujui_terms(): void
    {
        $this->from('/daftar')->post('/daftar', [
            'name' => 'Budi',
            'email' => 'budi2@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/daftar')->assertSessionHasErrors('terms');

        $this->assertGuest();
    }

    public function test_register_dibatasi_throttle(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', [
                'name' => 'Budi',
                'email' => 'tidak-valid',
                'password' => '123',
                'password_confirmation' => '123',
            ])->assertSessionHasErrors();
        }

        $this->post('/daftar', [
            'name' => 'Budi',
            'email' => 'tidak-valid',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertStatus(429);
    }

    public function test_lupa_sandi_mengirim_notifikasi_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->get('/lupa-sandi')->assertOk()->assertSee('Lupa Kata Sandi');

        $this->from('/lupa-sandi')->post('/lupa-sandi', [
            'email' => 'reset@example.com',
        ])->assertRedirect('/lupa-sandi')->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_sandi_berhasil_mengubah_password_dan_bisa_login(): void
    {
        $user = User::factory()->create([
            'email' => 'reset2@example.com',
            'password' => bcrypt('passwordlama'),
        ]);

        $token = Password::createToken($user);

        $this->get("/reset-sandi/{$token}?email=reset2@example.com")
            ->assertOk()
            ->assertSee('Reset Kata Sandi');

        $this->post('/reset-sandi', [
            'token' => $token,
            'email' => 'reset2@example.com',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect('/masuk')->assertSessionHas('success');

        $this->post('/masuk', [
            'email' => 'reset2@example.com',
            'password' => 'passwordlama',
        ])->assertSessionHas('error');

        $this->post('/masuk', [
            'email' => 'reset2@example.com',
            'password' => 'passwordbaru123',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }
}
