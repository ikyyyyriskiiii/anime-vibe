@extends('layouts.app')

@section('title', ($q !== '' ? 'Search: ' . $q : 'Most Popular') . ' — AniVibe')

@section('content')
    <div class="container page-catalog">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <span>{{ $q !== '' ? 'Search results' : 'Most Popular' }}</span>
        </nav>

        <header class="page-head">
            <h1 class="page-title">{{ $q !== '' ? 'Search results' : 'Most Popular' }}</h1>
            <p class="page-subtitle">
                @if ($q !== '')
                    Results for &ldquo;{{ $q }}&rdquo;
                @else
                    Most popular anime of all time
                @endif
            </p>
        </header>

        @if ($apiError)
            <div class="alert alert-error" role="alert">{{ $apiError }}</div>
        @endif

        <form class="catalog-toolbar" method="GET" action="{{ route('anime.index') }}">
            <div class="filter-pills">
                <a class="filter-pill {{ ($genre === '' && $tipe === '' && $statusTayang === '' && $musim === '' && $tahun === '') ? 'is-active' : '' }}" href="{{ route('anime.index', array_filter(['q' => $q, 'sort' => $sort])) }}">All</a>

                <label class="pill-select {{ $genre !== '' ? 'is-active' : '' }}">
                    <select name="genre" aria-label="Filter genre" onchange="this.form.submit()">
                        <option value="">Genre</option>
                        @foreach ($genres as $g)
                            <option value="{{ $g }}" @selected($genre === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>

                <label class="pill-select {{ $tipe !== '' ? 'is-active' : '' }}">
                    <select name="tipe" aria-label="Filter tipe" onchange="this.form.submit()">
                        <option value="">Type</option>
                        @foreach ($optsTipe as $t)
                            <option value="{{ $t }}" @selected($tipe === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>

                <label class="pill-select {{ $statusTayang !== '' ? 'is-active' : '' }}">
                    <select name="status_tayang" aria-label="Filter status" onchange="this.form.submit()">
                        <option value="">Status</option>
                        @foreach (['Airing' => 'Airing', 'Finished' => 'Finished', 'Upcoming' => 'Upcoming'] as $val => $label)
                            <option value="{{ $val }}" @selected($statusTayang === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>

                <label class="pill-select {{ $musim !== '' ? 'is-active' : '' }}">
                    <select name="musim" aria-label="Filter season" onchange="this.form.submit()">
                        <option value="">Season</option>
                        @foreach ($optsMusim as $val => $label)
                            <option value="{{ $val }}" @selected($musim === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>

                <label class="pill-select {{ $tahun !== '' ? 'is-active' : '' }}">
                    <select name="tahun" aria-label="Filter tahun" onchange="this.form.submit()">
                        <option value="">Year</option>
                        @foreach ($optsTahun as $th)
                            <option value="{{ $th }}" @selected((string) $tahun === (string) $th)>{{ $th }}</option>
                        @endforeach
                    </select>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>
            </div>

            <div class="filter-tools">
                <label class="sort-select">
                    <select name="sort" aria-label="Urutkan" onchange="this.form.submit()">
                        <option value="skor" @selected($sort === 'skor')>Sort: Popularity</option>
                        <option value="judul" @selected($sort === 'judul')>Sort: Title</option>
                        <option value="tahun" @selected($sort === 'tahun')>Sort: Year</option>
                        <option value="baru" @selected($sort === 'baru')>Sort: Newest</option>
                    </select>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>
                <div class="toolbar-search">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search anime..." aria-label="Cari anime di katalog">
                </div>
            </div>
        </form>

        <div class="result-row">
            <p>
                Showing {{ $anime->firstItem() ?? 0 }}&ndash;{{ $anime->lastItem() ?? 0 }} of {{ number_format($anime->total()) }} anime
            </p>
            <span class="result-source">Updated from Jikan</span>
        </div>

        @if ($anime->isEmpty())
            <div class="empty-panel">
                <h2>Tidak ada anime ditemukan</h2>
                <p>Coba kata kunci lain atau reset filter.</p>
                <a class="btn btn-primary" href="{{ route('anime.index') }}">Lihat semua anime</a>
            </div>
        @else
            <div class="catalog-grid">
                @foreach ($anime as $item)
                    <div class="catalog-card" data-anime-id="{{ $item->id }}">
                        @include('anime._card', ['item' => $item])
                        @auth
                            <button type="button"
                                class="catalog-add {{ in_array($item->id, $daftarIds, true) ? 'is-in-list' : '' }}"
                                data-add-anime
                                data-id="{{ $item->id }}"
                                data-judul="{{ $item->judul }}"
                                data-tipe="{{ $item->tipe }}"
                                data-tahun="{{ $item->tahun }}"
                                data-episode-total="{{ $item->episode }}"
                                data-poster="{{ $item->poster_url }}"
                                aria-label="Add {{ $item->judul }} to My List">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            </button>
                        @endauth
                    </div>
                @endforeach
            </div>

            {{ $anime->links() }}
        @endif
    </div>
@endsection

@push('scripts')
    @auth
        <script src="{{ asset('js/add-to-list.js') }}" defer></script>
    @endauth
@endpush
