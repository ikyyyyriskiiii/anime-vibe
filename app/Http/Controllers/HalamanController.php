<?php

namespace App\Http\Controllers;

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
}
