<?php

namespace Tests\Unit;

use App\Support\BerkasPublik;
use Illuminate\Http\Request;
use Tests\TestCase;

class BerkasPublikTest extends TestCase
{
    public function test_path_dari_url_menerima_url_storage_aplikasi(): void
    {
        $this->app->instance('request', Request::create('http://localhost/', 'GET'));

        $this->assertSame(
            'posters/abc.jpg',
            BerkasPublik::pathDariUrl('http://localhost/storage/posters/abc.jpg', 'posters')
        );
        $this->assertSame(
            'posters/abc.jpg',
            BerkasPublik::pathDariUrl('/storage/posters/abc.jpg', 'posters')
        );
    }

    public function test_path_dari_url_menolak_host_remote_folder_lain_dan_traversal(): void
    {
        $this->assertNull(BerkasPublik::pathDariUrl('https://cdn.example.com/storage/posters/abc.jpg', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl('http://localhost/storage/ulasan/abc.jpg', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl('http://localhost/storage/posters/../ulasan/abc.jpg', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl('http://localhost/storage/posters/', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl('http://localhost/gambar/poster.jpg', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl('', 'posters'));
        $this->assertNull(BerkasPublik::pathDariUrl(null, 'posters'));
    }

    public function test_path_valid_menolak_backslash_dan_folder_salah(): void
    {
        $this->assertNull(BerkasPublik::pathValid('posters\\abc.jpg', 'posters'));
        $this->assertNull(BerkasPublik::pathValid('posters', 'posters'));
        $this->assertSame('ulasan/abc.png', BerkasPublik::pathValid('ulasan/abc.png', 'ulasan'));
    }
}
