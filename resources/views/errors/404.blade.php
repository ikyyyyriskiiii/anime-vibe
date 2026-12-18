@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan - AniVibe')

@section('content')
    <div class="container page-narrow">
        <article class="panel">
            <span class="eyebrow-badge">Error 404</span>
            <h1 class="display-h2" style="margin-top: 12px;">Halaman tidak ditemukan</h1>
            <p class="muted" style="margin: 8px 0 24px;">Anime atau halaman yang kamu cari tidak ada. Coba cari judul lain lewat pencarian.</p>
            <div class="form-actions">
                <a href="{{ route('home') }}" class="btn btn-primary">Kembali ke beranda</a>
                <a href="{{ route('anime.index') }}" class="btn btn-secondary">Jelajahi katalog</a>
            </div>
        </article>
    </div>
@endsection
