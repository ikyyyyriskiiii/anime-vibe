@extends('layouts.app')

@php
    /** @var \App\Models\Anime $anime */
    $metaDetail = array_values(array_filter([
        $anime->studio,
        $anime->tahun,
        $anime->episode ? $anime->episode . ' episode' : null,
    ]));
    $episodes = $detail['episodes'] ?? [];
    $characters = $detail['characters'] ?? [];
    $trailerTersedia = (bool) $anime->trailer_youtube_id;
    $episodeLink = $trailerTersedia
        ? 'https://www.youtube.com/watch?v=' . $anime->trailer_youtube_id
        : 'https://www.youtube.com/results?search_query=' . urlencode($anime->judul . ' episode');
@endphp

@section('title', $anime->judul . ' — AniVibe')
@section('body-class', 'body-detail')
@section('meta-description', \Illuminate\Support\Str::limit(strip_tags($anime->sinopsis ?: 'Detail anime ' . $anime->judul . ' di AniVibe.'), 155))

@push('meta')
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $anime->judul }} — AniVibe">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($anime->sinopsis ?: ''), 155) }}">
    @if ($anime->poster_url)
        <meta property="og:image" content="{{ $anime->poster_url }}">
    @endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
@endpush

@section('content')
    <section class="detail-banner" @if ($anime->poster_url) style="--hero-bg: url('{{ $anime->poster_url }}')" @endif>
        <a class="detail-back" href="{{ route('anime.index') }}" aria-label="Kembali ke katalog">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <div class="hero-backdrop" aria-hidden="true"></div>
        <div class="hero-grad-left" aria-hidden="true"></div>
        <div class="hero-grad-bottom" aria-hidden="true"></div>
        <div class="container detail-banner-inner">
            <div class="detail-poster">
                <span class="poster-fallback" style="--fb-hue: {{ $anime->placeholder_hue }}" aria-hidden="true">{{ $anime->initial }}</span>
                @if ($anime->poster_url)
                    <img src="{{ $anime->poster_url }}" alt="Poster {{ $anime->judul }}" referrerpolicy="no-referrer" onerror="this.remove()">
                @endif
            </div>
            <div class="detail-info">
                <div class="detail-badges">
                    @if ($rank)
                        <span class="badge-rank">#{{ number_format($rank) }} PERINGKAT</span>
                    @endif
                    @if ($anime->tipe)
                        <span class="badge-format">{{ strtoupper($anime->tipe) }}</span>
                    @endif
                    @if ($anime->status_tayang)
                        <span class="badge-status status-{{ strtolower($anime->status_tayang) }}">{{ strtoupper(['Airing' => 'Sedang Tayang', 'Finished' => 'Selesai', 'Upcoming' => 'Akan Datang'][$anime->status_tayang] ?? $anime->status_tayang) }}</span>
                    @endif
                </div>

                <h1 class="detail-title">{{ $anime->judul }}</h1>
                @if ($anime->judul_alternatif)
                    <p class="detail-alt">{{ $anime->judul_alternatif }}</p>
                @endif

                <div class="detail-meta">
                    @if ($anime->skor !== null)
                        <span class="detail-rating">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                            <strong>{{ number_format((float) $anime->skor, 2) }}</strong>
                            <span>/ 10</span>
                        </span>
                    @endif
                    @foreach ($metaDetail as $m)
                        <span class="dot-sep">·</span>
                        <span class="meta-strong">{{ $m }}</span>
                    @endforeach
                </div>

                @if ($anime->genre_list)
                    <div class="genre-row">
                        @foreach ($anime->genre_list as $g)
                            <a class="chip" href="{{ route('anime.index', ['genre' => $g]) }}">{{ $g }}</a>
                        @endforeach
                    </div>
                @endif

                <div class="detail-actions">
                    @auth
                        <button type="button" class="btn btn-primary" data-add-anime
                            data-id="{{ $anime->id }}"
                            data-judul="{{ $anime->judul }}"
                            data-tipe="{{ $anime->tipe }}"
                            data-tahun="{{ $anime->tahun }}"
                            data-episode-total="{{ $anime->episode }}"
                            data-poster="{{ $anime->poster_url }}"
                            @if ($myEntry)
                                data-status="{{ $myEntry->status }}"
                                data-episode="{{ $myEntry->episode_ditonton }}"
                                data-skor="{{ $myEntry->skor }}"
                                data-favorit="{{ $myEntry->favorit ? '1' : '' }}"
                                data-catatan="{{ $myEntry->catatan }}"
                            @endif>
                            {{ $myEntry ? 'Ubah di Daftar Saya' : 'Tambah ke Daftar Saya' }}
                        </button>
                    @else
                        <a class="btn btn-primary" href="{{ route('login') }}">Tambah ke Daftar Saya</a>
                    @endauth
                    @if ($trailerTersedia)
                        <a class="btn btn-secondary" href="#trailer">Tonton Trailer</a>
                    @endif
                    @can('kelola-anime', $anime)
                        <a class="btn btn-ghost" href="{{ route('anime.edit', $anime) }}">Ubah</a>
                        <form method="POST" action="{{ route('anime.destroy', $anime) }}" class="inline-form" onsubmit="return confirm('Hapus anime ini dari database?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </section>

    <div class="container detail-content">
        <div class="detail-main">
            @if ($anime->sinopsis)
                <section class="detail-section" data-reveal>
                    <h2 class="block-title">Sinopsis</h2>
                    <p class="synopsis-text">{{ $anime->sinopsis }}</p>
                </section>
            @endif

            @if ($characters !== [])
                <section class="detail-section" data-reveal>
                    <h2 class="block-title">Karakter</h2>
                    <div class="char-grid">
                        @foreach ($characters as $karakter)
                            <div class="char-card">
                                <span class="char-avatar">
                                    @if (! empty($karakter['foto']))
                                        <img src="{{ $karakter['foto'] }}" alt="{{ $karakter['nama'] }}" referrerpolicy="no-referrer" onerror="this.remove()">
                                    @endif
                                    <span class="char-initial">{{ mb_strtoupper(mb_substr($karakter['nama'], 0, 1)) }}</span>
                                </span>
                                <span class="char-info">
                                    <span class="char-name">{{ $karakter['nama'] }}</span>
                                    <span class="char-role">{{ $karakter['peran'] }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($characters !== [] || $episodes !== [])
                <section class="detail-section" data-reveal id="episodes">
                    <div class="block-head">
                        <h2 class="block-title">Episode</h2>
                        @if (count($episodes) > 6)
                            <button type="button" class="link-arrow" data-episodes-toggle data-total="{{ count($episodes) }}">
                                Lihat semua episode ({{ count($episodes) }})
                            </button>
                        @endif
                    </div>
                    <div class="episode-list" data-episode-list>
                        @foreach ($episodes as $ep)
                            <a class="episode-row {{ $loop->index >= 6 ? 'is-extra' : '' }}" href="{{ $episodeLink }}" target="_blank" rel="noopener">
                                <span class="episode-num">{{ str_pad((string) $ep['nomor'], 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="episode-info">
                                    <span class="episode-title">{{ $ep['judul'] }}</span>
                                    @if ($ep['tanggal'])
                                        <span class="episode-date">{{ $ep['tanggal'] }}</span>
                                    @endif
                                </span>
                                <span class="episode-play">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($trailerTersedia)
                <section class="detail-section" data-reveal id="trailer">
                    <h2 class="block-title">Trailer</h2>
                    <div class="trailer-frame">
                        <iframe src="https://www.youtube.com/embed/{{ $anime->trailer_youtube_id }}" title="Trailer {{ $anime->judul }}" loading="lazy" allowfullscreen></iframe>
                    </div>
                </section>
            @endif

            @if ($myEntry && $myEntry->catatan)
                <section class="detail-section" data-reveal>
                    <h2 class="block-title">Catatan</h2>
                    <div class="note-panel">{{ $myEntry->catatan }}</div>
                </section>
            @endif

            <section class="detail-section" data-reveal id="ulasan">
                @php
                    $ulasanPengguna = auth()->check() ? $anime->ulasan->firstWhere('user_id', auth()->id()) : null;
                @endphp
                <div class="block-head">
                    <h2 class="block-title">Ulasan ({{ $anime->ulasan->count() }})</h2>
                    @auth
                        @if ($ulasanPengguna)
                            <a class="link-arrow" href="{{ route('ulasan.edit', $ulasanPengguna) }}">Ubah ulasanmu</a>
                        @endif
                    @endauth
                </div>

                @auth
                    @if ($ulasanPengguna)
                        <p class="panel panel-empty ulasan-sudah">
                            Kamu sudah menulis ulasan untuk anime ini.
                            <a class="auth-link" href="{{ route('ulasan.edit', $ulasanPengguna) }}">Ubah ulasan</a>
                        </p>
                    @else
                        <form class="panel ulasan-form" id="form-ulasan" method="POST" action="{{ route('ulasan.store', $anime) }}">
                            @csrf
                            <div class="field">
                                <label for="rating">Rating</label>
                                @include('ulasan._rating-dropdown', ['nilai' => (int) old('rating', 8), 'id' => 'rating'])
                                @error('rating')
                                    <span class="field-error" id="rating-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <p class="field">
                                <label for="komentar">Ulasan</label>
                                <textarea id="komentar" name="komentar" rows="2" required placeholder="Tulis pendapatmu..." @error('komentar') aria-invalid="true" aria-describedby="komentar-error" @enderror>{{ old('komentar') }}</textarea>
                                @error('komentar')
                                    <span class="field-error" id="komentar-error">{{ $message }}</span>
                                @enderror
                            </p>
                            <button type="submit" class="btn btn-primary">Kirim</button>
                        </form>
                    @endif
                @endauth

                @forelse ($anime->ulasan as $u)
                    @php
                        $namaUlasan = $u->user->name ?? 'Pengguna';
                    @endphp
                    <article class="panel ulasan-item">
                        <header class="ulasan-head">
                            <span class="ulasan-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($namaUlasan, 0, 1)) }}</span>
                            <div class="ulasan-who">
                                <strong class="ulasan-nama">{{ $namaUlasan }}</strong>
                                <span class="ulasan-meta">
                                    @if ($u->tanggal_tonton)
                                        Ditonton {{ $u->tanggal_tonton->translatedFormat('d M Y') }}
                                        <span class="dot-sep" aria-hidden="true">·</span>
                                    @endif
                                    <span class="ulasan-rating">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                                        {{ $u->rating }}/10
                                    </span>
                                </span>
                            </div>
                            @can('kelola-ulasan', $u)
                                <div class="ulasan-aksi">
                                    <a href="{{ route('ulasan.edit', $u) }}" class="btn btn-sm btn-secondary">Ubah</a>
                                    <form method="POST" action="{{ route('ulasan.destroy', $u) }}" onsubmit="return confirm('Hapus ulasan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            @endcan
                        </header>
                        @if ($u->komentar)
                            <p class="ulasan-teks">{{ $u->komentar }}</p>
                        @endif
                        @if ($u->foto_hasil)
                            <img class="ulasan-foto" src="{{ asset('storage/' . $u->foto_hasil) }}" alt="Foto ulasan {{ $namaUlasan }}" loading="lazy">
                        @endif
                    </article>
                @empty
                    <p class="panel panel-empty">Belum ada ulasan. Jadilah yang pertama menulis ulasan.</p>
                @endforelse
            </section>
        </div>

        @if ($related->isNotEmpty())
            <section class="detail-section detail-related" data-reveal>
                <h2 class="block-title">Anime Terkait</h2>
                <div class="cards-grid cards-grid-4">
                    @foreach ($related as $item)
                        @include('anime._card', ['item' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="@assetVersi('js/detail.js')" defer></script>
    <script src="@assetVersi('js/rating.js')" defer></script>
    @auth
        <script src="@assetVersi('js/add-to-list.js')" defer></script>
    @endauth
@endpush
