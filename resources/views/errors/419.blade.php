@extends('layouts.app')

@section('title', 'Sesi Berakhir - AniVibe')

@section('content')
    <div class="container page-narrow">
        <article class="panel">
            <span class="eyebrow-badge">Error 419</span>
            <h1 class="display-h2" style="margin-top: 12px;">Sesi kamu sudah berakhir</h1>
            <p class="muted" style="margin: 8px 0 24px;">Halaman terlalu lama terbuka. Muat ulang halaman lalu coba lagi.</p>
            <div class="form-actions">
                <a href="{{ url()->current() }}" class="btn btn-primary">Muat ulang halaman</a>
                <a href="{{ route('home') }}" class="btn btn-secondary">Kembali ke beranda</a>
            </div>
        </article>
    </div>
@endsection
