@extends('layouts.app')

@section('title', 'Kebijakan Privasi — AniVibe')

@section('content')
    <div class="container page-narrow">
        <header class="page-head" data-reveal>
            <h1 class="page-title">Kebijakan Privasi</h1>
            <p class="page-subtitle">Bagaimana AniVibe menangani datamu.</p>
        </header>

        <div class="panel prose-panel" data-reveal>
            <h2>Data yang disimpan</h2>
            <p>AniVibe menyimpan nama, alamat email, dan kata sandi terenkripsi untuk akunmu, serta data daftar pribadi (status, progres episode, skor, favorit) dan ulasan yang kamu tulis.</p>

            <h2>Penggunaan data</h2>
            <p>Data pribadi hanya digunakan untuk menampilkan daftar dan progresmu di AniVibe. Data katalog anime bersumber dari Jikan API (MyAnimeList) dengan cadangan AniList dan disimpan sebagai cache lokal.</p>

            <h2>Keamanan</h2>
            <p>Kata sandi di-hash dan tidak pernah ditampilkan dalam bentuk asli. Kamu dapat menghapus anime dari Daftar Saya kapan saja.</p>

            <a class="btn btn-secondary" href="{{ route('home') }}">Kembali ke Beranda</a>
        </div>
    </div>
@endsection
