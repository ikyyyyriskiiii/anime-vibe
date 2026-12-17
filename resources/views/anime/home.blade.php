@extends('layouts.app')

@section('title', 'Beranda - AniVibe')

@section('main-class', 'page page-home')

@section('content')
    <section class="hero">
        <span class="eyebrow-badge">Katalog anime pribadi</span>
        <h1 class="display-hero">Temukan anime<br>berikutnya.</h1>
        <p class="hero-lead">Kelola koleksi anime pribadimu: cari, filter, catat progres, tandai favorit, dan impor dari Jikan (MyAnimeList) dengan cadangan AniList.</p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="{{ route('anime.index') }}">Buka koleksi</a>
            <a class="btn" href="{{ route('anime.create') }}">+ Tambah anime</a>
            <a class="link-accent" href="{{ route('anime.import') }}">Impor dari Jikan &rarr;</a>
        </div>
    </section>

    <section class="stat-grid" aria-label="Ringkasan koleksi">
        <div class="stat-card"><span class="stat-label">Total anime</span><strong class="stat-value">{{ $total }}</strong></div>
        <div class="stat-card"><span class="stat-label">Selesai</span><strong class="stat-value">{{ $selesai }}</strong></div>
        <div class="stat-card"><span class="stat-label">Sedang ditonton</span><strong class="stat-value">{{ $sedang }}</strong></div>
        <div class="stat-card"><span class="stat-label">Favorit</span><strong class="stat-value">{{ $favorit }}</strong></div>
        <div class="stat-card"><span class="stat-label">Episode ditonton</span><strong class="stat-value">{{ $episodeDitonton }}</strong></div>
        <div class="stat-card"><span class="stat-label">Skor rata-rata</span><strong class="stat-value">{{ $skorRata !== null ? number_format($skorRata, 2) : '-' }}</strong></div>
    </section>

    <div class="home-columns">
        <section class="panel">
            <h2>Lanjut menonton</h2>
            @if ($lanjut->isEmpty())
                <p class="muted">Belum ada anime berstatus "Sedang ditonton".</p>
            @else
                <ul class="list">
                    @foreach ($lanjut as $item)
                        <li class="list-row">
                            <a href="{{ route('anime.show', $item) }}">{{ $item->judul }}</a>
                            <span class="meta">{{ $item->episode_ditonton ?? 0 }} / {{ $item->episode ?? '?' }} episode</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel">
            <h2>Favorit</h2>
            @if ($favoritList->isEmpty())
                <p class="muted">Belum ada anime favorit. Tandai lewat tombol favorit di panel detail.</p>
            @else
                <ul class="list">
                    @foreach ($favoritList as $item)
                        <li class="list-row">
                            <a href="{{ route('anime.show', $item) }}">{{ $item->judul }}</a>
                            <span class="meta">{{ $item->skor !== null ? 'Skor ' . number_format((float) $item->skor, 2) : '-' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="home-section">
        <div class="section-head">
            <div>
                <span class="eyebrow-badge">Terbaru</span>
                <h2 class="display-h2">Baru ditambahkan</h2>
            </div>
            <a href="{{ route('anime.index') }}" class="link-accent">Lihat semua &rarr;</a>
        </div>

        @if ($terbaru->isEmpty())
            <div class="panel">
                <p class="muted">Koleksi masih kosong. Mulai dengan <a class="link-accent" href="{{ route('anime.create') }}">menambah anime</a> atau <a class="link-accent" href="{{ route('anime.import') }}">impor dari Jikan</a>.</p>
            </div>
        @else
            <div class="results-grid">
                @foreach ($terbaru as $item)
                    <a class="card" href="{{ route('anime.show', $item) }}">
                        <span class="card-thumb">
                            @if ($item->poster_url)
                                <img class="card-poster" src="{{ $item->poster_url }}" alt="Poster {{ $item->judul }}" loading="lazy" referrerpolicy="no-referrer"
                                     onerror="this.onerror=null;this.outerHTML='<div class=&quot;card-poster is-empty&quot;>Tanpa poster</div>'">
                            @else
                                <span class="card-poster is-empty">Tanpa poster</span>
                            @endif
                            @if ($item->skor !== null)
                                <span class="score-badge"><span class="score-star">&#9733;</span> {{ rtrim(rtrim(number_format((float) $item->skor, 2, '.', ''), '0'), '.') }}</span>
                            @endif
                            @if ($item->favorit)
                                <span class="card-fav" aria-label="Favorit">&#9733;</span>
                            @endif
                        </span>
                        <h3 class="card-title">{{ $item->judul }}</h3>
                        <div class="card-meta">
                            <span>{{ $item->tahun ?: 'Tahun -' }}</span>
                            <span>{{ $item->status }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
