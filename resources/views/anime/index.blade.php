@extends('layouts.app')

@section('title', 'Catalog - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow-badge">Catalog</span>
            <h1>Catalog</h1>
            <p class="muted">Cari anime langsung dari Jikan (cadangan AniList). Hasil disimpan otomatis ke katalog dan di-cache.</p>
        </div>
    </div>

    @if (!empty($apiError))
        <div class="alert alert-error">{{ $apiError }}</div>
    @endif

    <form class="catalog-toolbar" id="search-form" role="search" method="GET" action="{{ route('anime.index') }}">
        <label for="search-input">Cari anime</label>
        <div class="search-row">
            <input id="search-input" name="q" type="search" value="{{ $q }}" placeholder="Contoh: Frieren, One Piece..." autocomplete="off" spellcheck="false">
            <button type="submit" class="btn btn-primary">Cari</button>
        </div>
        <div class="filter-row">
            <select name="genre" aria-label="Filter genre">
                <option value="">Semua genre</option>
                @foreach ($genres as $g)
                    <option value="{{ $g }}" @selected($genre === $g)>{{ $g }}</option>
                @endforeach
            </select>
            <select id="sort-by" name="sort" aria-label="Urutkan">
                <option value="baru" @selected($sort === 'baru')>Terbaru</option>
                <option value="judul" @selected($sort === 'judul')>Judul A-Z</option>
                <option value="skor" @selected($sort === 'skor')>Skor tertinggi</option>
                <option value="tahun" @selected($sort === 'tahun')>Tahun terbaru</option>
            </select>
            <button type="submit" class="btn">Terapkan</button>
        </div>
    </form>

    <div class="results-head">
        <h2 id="results-title">
            @if ($q !== '')
                Hasil untuk "{{ $q }}"
            @else
                Catalog anime
            @endif
        </h2>
        <span class="muted small">{{ number_format($anime->total(), 0, ',', '.') }} judul</span>
    </div>

    <div class="results-status" id="results-status" role="status" aria-live="polite" @if ($anime->isNotEmpty()) hidden @endif>
        Belum ada anime yang cocok di catalog.
    </div>

    <div class="results-grid" id="results-grid">
        @foreach ($anime as $item)
            <article class="catalog-card">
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
                    <span class="card-title">{{ $item->judul }}</span>
                    <span class="card-meta">
                        <span>{{ $item->tahun ?: 'Tahun -' }}</span>
                    </span>
                </a>
                @auth
                    <button type="button" class="catalog-add {{ in_array($item->id, $daftarIds) ? 'is-in-list' : '' }}"
                            data-add-anime
                            data-id="{{ $item->id }}"
                            data-judul="{{ $item->judul }}"
                            aria-label="Add {{ $item->judul }} to My List"
                            title="{{ in_array($item->id, $daftarIds) ? 'Edit di My List' : 'Add to My List' }}">+</button>
                @endauth
            </article>
        @endforeach
    </div>

    @if ($anime->hasPages())
        <div class="pagination-wrap">
            {{ $anime->links() }}
        </div>
    @endif

    @auth
        @include('anime._modal-tambah')
    @endauth
@endsection

@push('scripts')
    <script>
        window.ANIME_BASE = @json(url('/anime'));
        window.CSRF_TOKEN = @json(csrf_token());
    </script>
    <script src="{{ asset('js/add-to-list.js') }}" defer></script>
@endpush
