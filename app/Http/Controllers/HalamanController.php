<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\View\View;

class HalamanController extends Controller
{
    public function lupaSandi(): View
    {
        return view('halaman.lupa-sandi');
    }

    public function privasi(): View
    {
        return view('halaman.privasi');
    }

    public function ketentuan(): View
    {
        return view('halaman.ketentuan');
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('anime.index'), 'priority' => '0.9'],
            ['loc' => route('anime.index', ['status_tayang' => 'Airing']), 'priority' => '0.7'],
            ['loc' => route('anime.index', ['musim' => 'fall']), 'priority' => '0.6'],
            ['loc' => route('privasi'), 'priority' => '0.3'],
            ['loc' => route('ketentuan'), 'priority' => '0.3'],
        ];

        return response()->view('halaman.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
