@extends('layouts.app')

@section('title', 'Terms of Use — AniVibe')

@section('content')
    <div class="container page-narrow">
        <header class="page-head" data-reveal>
            <h1 class="page-title">Terms of Use</h1>
            <p class="page-subtitle">Ketentuan penggunaan AniVibe.</p>
        </header>

        <div class="panel prose-panel" data-reveal>
            <h2>Penggunaan layanan</h2>
            <p>AniVibe adalah aplikasi pelacak daftar anime pribadi. Kamu setuju menggunakan layanan ini untuk keperluan pribadi dan tidak menyalahgunakan fitur ulasan atau data katalog.</p>

            <h2>Konten dan data anime</h2>
            <p>Data anime, poster, dan sinopsis berasal dari Jikan API (MyAnimeList) dan AniList. AniVibe tidak memiliki konten tersebut dan hanya menampilkannya sebagai referensi.</p>

            <h2>Akun</h2>
            <p>Kamu bertanggung jawab menjaga kerahasiaan kata sandi akunmu. Ulasan yang melanggar ketentuan dapat dihapus oleh admin.</p>

            <a class="btn btn-secondary" href="{{ route('home') }}">Back to Home</a>
        </div>
    </div>
@endsection
