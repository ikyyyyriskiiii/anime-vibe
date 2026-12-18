@extends('layouts.app')

@section('title', 'Terjadi Kesalahan - AniVibe')

@section('content')
    <div class="container page-narrow">
        <article class="panel">
            <span class="eyebrow-badge">Error 500</span>
            <h1 class="display-h2" style="margin-top: 12px;">Terjadi kesalahan di server</h1>
            <p class="muted" style="margin: 8px 0 24px;">Kami sudah kehilangan jejak di sini. Coba beberapa saat lagi atau kembali ke beranda.</p>
            <div class="form-actions">
                <a href="{{ route('home') }}" class="btn btn-primary">Kembali ke beranda</a>
            </div>
        </article>
    </div>
@endsection
