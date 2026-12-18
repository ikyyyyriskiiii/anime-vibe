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
        <section class="section">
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
