@extends('layouts.app')

@section('title', 'Akses Ditolak - AniVibe')

@section('content')
    <div class="container page-narrow">
        <article class="panel">
            <span class="eyebrow-badge">Error 403</span>
            <h1 class="display-h2" style="margin-top: 12px;">Akses ditolak</h1>
            <p class="muted" style="margin: 8px 0 24px;">Anda tidak memiliki izin untuk membuka halaman ini.</p>
            <div class="form-actions">
                <a href="{{ route('home') }}" class="btn btn-primary">Kembali ke beranda</a>
            </div>
        </article>
    </div>
@endsection
