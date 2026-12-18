@extends('layouts.app')

@section('title', 'AniVibe — Lacak, Temukan & Atur Anime')
@section('meta-description', 'AniVibe — katalog, pencarian, dan daftar tontonan anime pribadimu dengan data dari MyAnimeList.')

@push('head')
    <style>
        .hero-slide { --hero-bg: none; }
    </style>
@endpush

@section('content')
    {{-- HERO --}}
    @if ($heroSlides->isNotEmpty())
        <section class="hero" data-hero>
            @foreach ($heroSlides as $i => $slide)
                @php
                    $latarHero = $slide->trailer_youtube_id
                        ? 'https://i.ytimg.com/vi/' . $slide->trailer_youtube_id . '/maxresdefault.jpg'
                        : $slide->poster_url;
                @endphp
                <div class="hero-slide {{ $i === 0 ? 'is-active' : '' }} {{ $slide->trailer_youtube_id ? 'is-trailer' : 'is-poster' }}" data-slide data-poster="{{ $slide->poster_url }}" @if ($latarHero) style="--hero-bg: url('{{ $latarHero }}')" @endif>
                    <div class="hero-backdrop" aria-hidden="true"></div>
                    <div class="hero-grad-left" aria-hidden="true"></div>
                    <div class="hero-grad-bottom" aria-hidden="true"></div>
                    <div class="hero-content">
                        <div class="hero-eyebrow">
                            <span class="badge-soft">MUSIM INI</span>
                            @if ($slide->skor !== null)
                                <span class="hero-score">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                                    <strong>{{ number_format((float) $slide->skor, 2) }}</strong>
                                    <span>/ 10</span>
                                </span>
                            @endif
                        </div>
                        <h1 class="hero-title">{{ $slide->judul }}</h1>
                        @if ($slide->judul_alternatif)
                            <p class="hero-alt">{{ $slide->judul_alternatif }}</p>
                        @endif
                        <div class="hero-meta">
                            @php
                                $metaHero = array_values(array_filter([
                                    $slide->studio,
                                    $slide->tahun,
                                    $slide->episode ? $slide->episode . ' episode' : null,
                                    $slide->tipe,
                                ]));
                            @endphp
                            @foreach ($metaHero as $idx => $m)
                                @if ($idx > 0)<span class="dot-sep">·</span>@endif
                                <span>{{ $m }}</span>
                            @endforeach
                        </div>
                        @if ($slide->genre_list)
                            <div class="genre-row">
                                @foreach (array_slice($slide->genre_list, 0, 4) as $g)
                                    <span class="chip">{{ $g }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if ($slide->sinopsis)
                            <p class="hero-synopsis">{{ \Illuminate\Support\Str::limit($slide->sinopsis, 240) }}</p>
                        @endif
                        <div class="hero-actions">
                            @auth
                                <button type="button" class="btn btn-primary" data-add-anime
                                    data-id="{{ $slide->id }}" data-judul="{{ $slide->judul }}"
                                    data-tipe="{{ $slide->tipe }}" data-tahun="{{ $slide->tahun }}"
                                    data-episode-total="{{ $slide->episode }}" data-poster="{{ $slide->poster_url }}">Tambah ke Daftar Saya</button>
                            @else
                                <a class="btn btn-primary" href="{{ route('login') }}">Tambah ke Daftar Saya</a>
                            @endauth
                            <a class="btn btn-secondary" href="{{ route('anime.show', $slide) }}">Lihat Detail</a>
                        </div>
                    </div>
                </div>
            @endforeach
            @if ($heroSlides->count() > 1)
                <div class="hero-indicator" aria-hidden="true">
                    @foreach ($heroSlides as $i => $s)
                        <span class="hero-bar {{ $i === 0 ? 'is-active' : '' }}" data-bar></span>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <section class="hero hero-kosong">
            <div class="hero-content">
                <div class="hero-eyebrow"><span class="badge-soft">MUSIM INI</span></div>
                <h1 class="hero-title">AniVibe</h1>
                <p class="hero-synopsis">Belum ada data anime musim berjalan. Coba buka Katalog atau muat ulang nanti.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="{{ route('anime.index') }}">Jelajahi Katalog</a>
                </div>
            </div>
        </section>
    @endif

    {{-- IN SEASON --}}
    @if ($inSeason->isNotEmpty())
        <section class="section" data-reveal>
            <div class="container">
                <div class="section-head">
                    <h2 class="section-title">Musim Ini</h2>
                    <a class="link-arrow" href="{{ route('anime.index', ['status_tayang' => 'Airing']) }}">
                        Lihat semua
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                </div>
                <div class="cards-grid cards-grid-6">
                    @foreach ($inSeason as $item)
                        @include('anime._card', ['item' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- TOP ANIME --}}
    @if ($topWeekly->isNotEmpty())
        <section class="section section-top" data-reveal>
            <div class="container">
                <div class="section-head section-head-tabs">
                    <h2 class="section-title">Anime Teratas</h2>
                    <div class="tabs" role="tablist" data-top-tabs>
                        <button type="button" class="tab is-active" role="tab" aria-selected="true" data-top-tab="weekly">Mingguan</button>
                        <button type="button" class="tab" role="tab" aria-selected="false" data-top-tab="monthly">Bulanan</button>
                    </div>
                </div>

                @foreach (['weekly' => $topWeekly, 'monthly' => $topMonthly] as $kunci => $daftar)
                    <div class="top-panel {{ $kunci === 'weekly' ? 'is-active' : '' }}" data-top-panel="{{ $kunci }}">
                        <div class="top-columns">
                            @foreach ($daftar->values()->chunk(4) as $kolom)
                                <div class="top-column">
                                    @foreach ($kolom as $idx => $item)
                                        @php
                                            $rank = ($kunci === 'monthly' ? 0 : 0) + $loop->parent->index * 4 + $idx + 1;
                                            $metaTop = array_filter([
                                                $item->tipe,
                                                $item->tahun,
                                                $item->episode ? $item->episode . ' eps' : null,
                                            ]);
                                        @endphp
                                        <a class="top-row" href="{{ route('anime.show', $item) }}">
                                            <span class="top-rank">{{ str_pad((string) $rank, 2, '0', STR_PAD_LEFT) }}</span>
                                            <span class="top-poster">
                                                <span class="poster-fallback" style="--fb-hue: {{ $item->placeholder_hue }}" aria-hidden="true">{{ $item->initial }}</span>
                                                @if ($item->poster_url)
                                                    <img src="{{ $item->poster_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                                                @endif
                                            </span>
                                            <span class="top-info">
                                                <span class="top-title">{{ $item->judul }}</span>
                                                <span class="top-meta">{{ $metaTop !== [] ? implode(' · ', $metaTop) : '-' }}</span>
                                            </span>
                                            @if ($item->skor !== null)
                                                <span class="top-score">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                                                    {{ number_format((float) $item->skor, 2) }}
                                                </span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- PERSONAL (khusus user login) --}}
    @auth
        <section class="section section-personal" data-reveal>
            <div class="container">
                <div class="section-head">
                    <h2 class="section-title">Daftar Saya</h2>
                    <a class="link-arrow" href="{{ route('my-list') }}">
                        Daftar Saya
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                </div>

                <div class="stat-strip">
                    <div class="stat-cell"><strong>{{ $stats['total'] }}</strong><span>TOTAL</span></div>
                    <div class="stat-cell"><strong>{{ $stats['sedang'] }}</strong><span>SEDANG DITONTON</span></div>
                    <div class="stat-cell"><strong>{{ $stats['selesai'] }}</strong><span>SELESAI</span></div>
                    <div class="stat-cell"><strong>{{ $stats['favorit'] }}</strong><span>FAVORIT</span></div>
                    <div class="stat-cell"><strong>{{ $stats['episode'] }}</strong><span>EPISODE</span></div>
                    <div class="stat-cell"><strong>{{ $stats['skor'] !== null ? number_format((float) $stats['skor'], 2) : '-' }}</strong><span>RATA-RATA SKOR</span></div>
                </div>

                <div class="personal-grid">
                    <div class="panel">
                        <h3 class="panel-title">Lanjut Menonton</h3>
                        @if ($lanjut->isNotEmpty())
                            <div class="mini-list">
                                @foreach ($lanjut as $entri)
                                    <a class="mini-row" href="{{ route('anime.show', $entri->anime) }}">
                                        <span class="mini-poster">
                                            <span class="poster-fallback" style="--fb-hue: {{ $entri->anime->placeholder_hue }}" aria-hidden="true">{{ $entri->anime->initial }}</span>
                                            @if ($entri->anime->poster_url)
                                                <img src="{{ $entri->anime->poster_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                                            @endif
                                        </span>
                                        <span class="mini-info">
                                            <span class="mini-title">{{ $entri->anime->judul }}</span>
                                            <span class="mini-meta">{{ $entri->episode_ditonton ?? 0 }} / {{ $entri->anime->episode ?? '?' }} eps</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="panel-empty">Belum ada yang sedang ditonton.</p>
                        @endif
                    </div>
                    <div class="panel">
                        <h3 class="panel-title">Favorit</h3>
                        @if ($favoritList->isNotEmpty())
                            <div class="mini-list">
                                @foreach ($favoritList as $entri)
                                    <a class="mini-row" href="{{ route('anime.show', $entri->anime) }}">
                                        <span class="mini-poster">
                                            <span class="poster-fallback" style="--fb-hue: {{ $entri->anime->placeholder_hue }}" aria-hidden="true">{{ $entri->anime->initial }}</span>
                                            @if ($entri->anime->poster_url)
                                                <img src="{{ $entri->anime->poster_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                                            @endif
                                        </span>
                                        <span class="mini-info">
                                            <span class="mini-title">{{ $entri->anime->judul }}</span>
                                            <span class="mini-meta">{{ $entri->anime->tahun ?? '-' }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="panel-empty">Belum ada favorit.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endauth

    {{-- CTA (tamu) --}}
    @guest
        <section class="cta-section" data-reveal>
            <div class="container">
                <div class="cta-card">
                    <p class="cta-eyebrow">GRATIS SEPENUHNYA</p>
                    <h2 class="cta-title">Lacak progresmu,<br>atur daftar animemu</h2>
                    <p class="cta-text">Catat semua yang kamu tonton, skormu, dan masih banyak lagi.</p>
                    <div class="cta-actions">
                        <a class="btn btn-primary" href="{{ route('register') }}">Buat akun gratis</a>
                        <a class="btn btn-secondary" href="{{ route('login') }}">Masuk</a>
                    </div>
                </div>
            </div>
        </section>
    @endguest
@endsection

@push('scripts')
    <script src="@assetVersi('js/home.js')" defer></script>
    @auth
        <script src="@assetVersi('js/add-to-list.js')" defer></script>
    @endauth
@endpush
