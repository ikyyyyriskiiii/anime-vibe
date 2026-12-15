@extends('layouts.app')

@section('title', 'Beranda - Anime Vibe')

@section('main-class', 'page home')

@section('content')
    <section class="panel home-hero">
        <p class="eyebrow">Beranda</p>
        <h1>Selamat datang di Anime Vibe</h1>
        <p class="muted">Kelola koleksi anime pribadimu: cari, filter, catat progres, tandai favorit, dan impor dari Jikan (MyAnimeList) dengan cadangan AniList.</p>
        <div class="home-cta">
            <a class="btn-primary" href="{{ route('anime.index') }}">Buka Koleksi</a>
            <a class="btn" href="{{ route('anime.create') }}">+ Tambah Anime</a>
            <a class="btn" href="{{ route('anime.import') }}">Impor dari Jikan</a>
        </div>
    </section>

    <div class="stat-grid">
        <div class="panel stat-card"><span class="stat-label">Total anime</span><strong class="stat-value">{{ $total }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Selesai</span><strong class="stat-value">{{ $selesai }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Sedang ditonton</span><strong class="stat-value">{{ $sedang }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Favorit</span><strong class="stat-value">{{ $favorit }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Episode ditonton</span><strong class="stat-value">{{ $episodeDitonton }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Skor rata-rata</span><strong class="stat-value">{{ $skorRata !== null ? number_format($skorRata, 2) : '-' }}</strong></div>
    </div>

    <section class="panel home-section">
        <h2>Menu fitur</h2>
        <div class="feature-grid">
            <a class="feature-card" href="{{ route('anime.index') }}">
                <strong>Koleksi Anime</strong>
                <span>Cari di koleksi, filter genre/status/favorit, urutkan, pilih kartu untuk detail dan latar trailer, dan tombol Acak.</span>
            </a>
            <a class="feature-card" href="{{ route('anime.create') }}">
                <strong>Tambah Anime</strong>
                <span>Isi form manual atau cari dari Jikan (cadangan: AniList) untuk mengisi judul, tahun, genre, skor, episode, poster, trailer, dan sinopsis otomatis.</span>
            </a>
            <a class="feature-card" href="{{ route('anime.import') }}">
                <strong>Impor dari Jikan</strong>
                <span>Cari beberapa anime sekaligus, centang yang diinginkan, lalu impor massal ke koleksi.</span>
            </a>
            <a class="feature-card" href="{{ route('anime.statistik') }}">
                <strong>Statistik Koleksi</strong>
                <span>Lihat total, status, favorit, episode ditonton, skor rata-rata, genre teratas, tahun rilis, dan skor tertinggi.</span>
            </a>
            <a class="feature-card" href="{{ route('anime.saran') }}">
                <strong>Saran Tontonan AI</strong>
                <span>Dapat saran anime berikutnya dari koleksi yang belum pernah ditonton, disesuaikan dengan genre dan skor favoritmu.</span>
            </a>
            <a class="feature-card" href="{{ route('anime.export') }}">
                <strong>Ekspor CSV</strong>
                <span>Unduh seluruh koleksi beserta favorit, progres episode, dan catatan pribadi dalam satu file CSV.</span>
            </a>
            <div class="feature-card feature-card-info">
                <strong>Favorit &amp; Progres</strong>
                <span>Di panel detail koleksi: tandai ★ favorit, simpan progres episode (otomatis "Selesai" bila penuh), dan tulis catatan lewat Edit.</span>
            </div>
        </div>
    </section>

    <div class="home-columns">
        <section class="panel home-section">
            <h2>Lanjut menonton</h2>
            @if ($lanjut->isEmpty())
                <p class="muted">Belum ada anime berstatus "Sedang ditonton".</p>
            @else
                <ul class="home-list">
                    @foreach ($lanjut as $item)
                        <li>
                            <a href="{{ route('anime.show', $item) }}">{{ $item->judul }}</a>
                            <span class="muted">
                                {{ $item->episode_ditonton ?? 0 }} / {{ $item->episode ?? '?' }} episode
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel home-section">
            <h2>Favorit</h2>
            @if ($favoritList->isEmpty())
                <p class="muted">Belum ada anime favorit. Tandai lewat tombol ☆ Favorit di panel detail.</p>
            @else
                <ul class="home-list">
                    @foreach ($favoritList as $item)
                        <li>
                            <a href="{{ route('anime.show', $item) }}">★ {{ $item->judul }}</a>
                            <span class="muted">{{ $item->skor !== null ? 'Skor ' . number_format((float) $item->skor, 2) : '-' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="panel home-section">
        <div class="section-head">
            <h2>Terbaru ditambahkan</h2>
            <a href="{{ route('anime.index') }}" class="small">Buka koleksi &rarr;</a>
        </div>
        @if ($terbaru->isEmpty())
            <p class="muted">Koleksi masih kosong. Mulai dengan <a href="{{ route('anime.create') }}">menambah anime</a> atau <a href="{{ route('anime.import') }}">impor dari Jikan</a>.</p>
        @else
            <ul class="home-list">
                @foreach ($terbaru as $item)
                    <li>
                        <a href="{{ route('anime.show', $item) }}">{{ $item->judul }}</a>
                        <span class="muted">{{ $item->tahun ?? '-' }} &middot; {{ $item->status }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
