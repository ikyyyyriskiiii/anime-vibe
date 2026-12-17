@extends('layouts.app')

@section('title', 'AniVibe')

@section('main-class', 'page page-home')

@section('content')
    @if ($hero)
        <section class="hero-featured" @if ($hero->poster_url) style="--hero-img: url('{{ $hero->poster_url }}')" @endif>
            <div class="hero-featured-body">
                <span class="eyebrow-badge">Sedang tayang</span>
                <h1 class="display-hero">{{ $hero->judul }}</h1>
                <div class="hero-meta">
                    @if ($hero->skor !== null)
                        <span class="hero-score"><span class="score-star">&#9733;</span> {{ rtrim(rtrim(number_format((float) $hero->skor, 2, '.', ''), '0'), '.') }}</span>
                    @endif
                    @if ($hero->tahun)
                        <span>{{ $hero->tahun }}</span>
                    @endif
                    @if ($hero->episode)
                        <span>{{ $hero->episode }} eps</span>
                    @endif
                    @if ($hero->genre_list)
                        <span class="hero-genres">{{ implode(' / ', array_slice($hero->genre_list, 0, 3)) }}</span>
                    @endif
                </div>
                @if ($hero->sinopsis)
                    <p class="hero-lead">{{ \Illuminate\Support\Str::limit($hero->sinopsis, 220) }}</p>
                @endif
                <div class="hero-actions">
                    <a class="btn btn-primary" href="{{ route('anime.show', $hero) }}">Lihat detail</a>
                    @auth
                        <a class="btn" href="{{ route('my-list') }}">My List</a>
                    @else
                        <a class="btn" href="{{ route('login') }}">Sign in</a>
                    @endauth
                </div>
            </div>
        </section>
    @else
        <section class="hero">
            <span class="eyebrow-badge">Katalog anime</span>
            <h1 class="display-hero">Temukan anime<br>berikutnya.</h1>
            <p class="hero-lead">Catalog mengambil data anime secara otomatis dari Jikan (cadangan AniList) lalu menyimpannya ke cache. Masuk untuk menyimpan daftarmu sendiri.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ route('anime.index') }}">Buka catalog</a>
                @auth
                    <a class="btn" href="{{ route('my-list') }}">My List</a>
                @else
                    <a class="btn" href="{{ route('login') }}">Sign in</a>
                @endauth
            </div>
        </section>
    @endif

    @if ($inSeason->isNotEmpty())
        <section class="home-section">
            <div class="section-head">
                <div>
                    <span class="eyebrow-badge">In Season</span>
                    <h2 class="display-h2">Sedang tayang</h2>
                </div>
                <a href="{{ route('anime.index') }}" class="link-accent">View all &rarr;</a>
            </div>
            <div class="results-grid">
                @foreach ($inSeason as $item)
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
                        </span>
                        <h3 class="card-title">{{ $item->judul }}</h3>
                        <div class="card-meta">
                            <span>{{ $item->tahun ?: 'Tahun -' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @auth
        <section class="stat-grid" aria-label="Ringkasan My List">
            <div class="stat-card"><span class="stat-label">Total</span><strong class="stat-value">{{ $stats['total'] }}</strong></div>
            <div class="stat-card"><span class="stat-label">Sedang ditonton</span><strong class="stat-value">{{ $stats['sedang'] }}</strong></div>
            <div class="stat-card"><span class="stat-label">Selesai</span><strong class="stat-value">{{ $stats['selesai'] }}</strong></div>
            <div class="stat-card"><span class="stat-label">Favorit</span><strong class="stat-value">{{ $stats['favorit'] }}</strong></div>
            <div class="stat-card"><span class="stat-label">Episode ditonton</span><strong class="stat-value">{{ $stats['episode'] }}</strong></div>
            <div class="stat-card"><span class="stat-label">Skor rata-rata</span><strong class="stat-value">{{ $stats['skor'] !== null ? number_format($stats['skor'], 2) : '-' }}</strong></div>
        </section>

        <div class="home-columns">
            <section class="panel">
                <h2>Lanjut menonton</h2>
                @if ($lanjut->isEmpty())
                    <p class="muted">Belum ada anime berstatus "Sedang ditonton".</p>
                @else
                    <ul class="list">
                        @foreach ($lanjut as $item)
                            @if ($item->anime)
                                <li class="list-row">
                                    <a href="{{ route('anime.show', $item->anime) }}">{{ $item->anime->judul }}</a>
                                    <span class="meta">{{ $item->episode_ditonton ?? 0 }} / {{ $item->anime->episode ?? '?' }} episode</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel">
                <h2>Favorit</h2>
                @if ($favoritList->isEmpty())
                    <p class="muted">Belum ada anime favorit. Tandai lewat My List.</p>
                @else
                    <ul class="list">
                        @foreach ($favoritList as $item)
                            @if ($item->anime)
                                <li class="list-row">
                                    <a href="{{ route('anime.show', $item->anime) }}">{{ $item->anime->judul }}</a>
                                    <span class="meta">{{ $item->skor !== null ? 'Skor ' . number_format((float) $item->skor, 2) : '-' }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @else
        <section class="cta-band panel">
            <div>
                <span class="eyebrow-badge">Gratis</span>
                <h2 class="display-h2">Simpan daftarmu sendiri.</h2>
                <p class="muted">Sign up untuk mencatat progres episode, memberi skor, dan menandai favorit.</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn-primary" href="{{ route('register') }}">Sign up</a>
                <a class="btn" href="{{ route('login') }}">Sign in</a>
            </div>
        </section>
    @endauth
@endsection
