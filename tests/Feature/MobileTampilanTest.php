<?php

namespace Tests\Feature;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileTampilanTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $email = 'mobile@example.test'): User
    {
        return User::create([
            'name' => 'Pengguna Mobile',
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => 'user',
        ]);
    }

    private function buatAnime(): Anime
    {
        return Anime::create([
            'judul' => 'Anime Mobile',
            'tahun' => 2024,
            'tipe' => 'TV',
            'status_tayang' => 'Finished',
            'musim' => 'fall',
            'studio' => 'Studio Uji',
            'genre' => 'Action',
            'skor' => 8.0,
            'episode' => 12,
            'sinopsis' => 'Sinopsis uji.',
        ]);
    }

    public function test_tamu_mendapat_topbar_burger_drawer_dan_bottom_nav(): void
    {
        config(['services.auto_catalog' => false]);
        $this->buatAnime();

        $this->get('/')
            ->assertOk()
            ->assertSee('class="nav-burger"', false)
            ->assertSee('data-drawer-open', false)
            ->assertSee('id="mobile-drawer"', false)
            ->assertSee('class="m-bottom-nav"', false)
            ->assertSee('class="nav-search-link"', false)
            ->assertSee('data-search-open', false)
            ->assertSee('id="m-search"', false)
            ->assertSee('class="m-search-form"', false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee(route('my-list'), false);
    }

    public function test_user_login_melihat_tab_daftar_saya_profil_dan_menu_akun_di_drawer(): void
    {
        config(['services.auto_catalog' => false]);
        $user = $this->buatUser();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('class="nav-avatar-mobile"', false)
            ->assertSee('class="m-drawer-profile"', false)
            ->assertSee('class="m-bottom-nav"', false)
            ->assertSee(route('my-list'), false)
            ->assertSee(route('profil.edit'), false)
            ->assertSee('class="m-drawer-logout"', false)
            ->assertSee('Keluar');
    }

    public function test_halaman_masuk_dan_daftar_punya_tombol_kembali_di_mobile(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('class="auth-back"', false)
            ->assertSee('aria-label="Kembali ke beranda"', false);

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('class="auth-back"', false);
    }

    public function test_detail_anime_punya_tombol_kembali_mobile_dan_katalog_punya_anchor_cari(): void
    {
        $anime = $this->buatAnime();

        $this->get("/anime/{$anime->id}")
            ->assertOk()
            ->assertSee('class="detail-back"', false)
            ->assertSee('aria-label="Kembali ke katalog"', false);

        $this->get('/anivibe')
            ->assertOk()
            ->assertSee('body-catalog', false)
            ->assertSee('class="toolbar-search" id="cari"', false);
    }
}
