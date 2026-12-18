@extends('layouts.app')

@section('title', ($q !== '' ? 'Search: ' . $q : 'Most Popular') . ' — AniVibe')

@section('content')
    <div class="container page-catalog">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <span>{{ $q !== '' ? 'Search results' : 'Most Popular' }}</span>
        </nav>

        <header class="page-head" data-reveal>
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

        @php
            $paramKatalog = array_filter([
                'q' => $q,
                'genre' => $genre,
                'tipe' => $tipe,
                'status_tayang' => $statusTayang,
                'musim' => $musim,
                'tahun' => $tahun,
                'sort' => $sort === 'skor' ? '' : $sort,
            ], fn ($v) => $v !== '' && $v !== null);
            $urlFilter = function (string $key, string $value) use ($paramKatalog) {
                $params = $paramKatalog;
                if ($value === '') {
                    unset($params[$key]);
                } else {
                    $params[$key] = $value;
                }
                return route('anime.index', $params);
            };
            $labelSort = ['skor' => 'Sort: Popularity', 'judul' => 'Sort: Title', 'tahun' => 'Sort: Year', 'baru' => 'Sort: Newest'][$sort] ?? 'Sort: Popularity';
            $labelMusim = $optsMusim[$musim] ?? null;
            $filterAktif = $genre !== '' || $tipe !== '' || $statusTayang !== '' || $musim !== '' || $tahun !== '';
        @endphp

        <div class="catalog-toolbar" data-reveal>
            <div class="filter-pills">
                <a class="filter-pill {{ ! $filterAktif ? 'is-active' : '' }}" href="{{ route('anime.index', array_filter(['q' => $q, 'sort' => $sort === 'skor' ? '' : $sort])) }}">All</a>

                <details class="dropdown pill-dropdown {{ $genre !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $genre !== '' ? $genre : 'Genre' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $genre === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('genre', '') }}">All genres</a>
                        @foreach ($genres as $g)
                            <a class="dropdown-item {{ $genre === $g ? 'is-selected' : '' }}" href="{{ $urlFilter('genre', $g) }}">{{ $g }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $tipe !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $tipe !== '' ? $tipe : 'Type' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $tipe === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('tipe', '') }}">All types</a>
                        @foreach ($optsTipe as $t)
                            <a class="dropdown-item {{ $tipe === $t ? 'is-selected' : '' }}" href="{{ $urlFilter('tipe', $t) }}">{{ $t }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $statusTayang !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $statusTayang !== '' ? $statusTayang : 'Status' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $statusTayang === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('status_tayang', '') }}">All status</a>
                        @foreach (['Airing' => 'Airing', 'Finished' => 'Finished', 'Upcoming' => 'Upcoming'] as $val => $label)
                            <a class="dropdown-item {{ $statusTayang === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('status_tayang', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $musim !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $labelMusim ?? 'Season' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $musim === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('musim', '') }}">All seasons</a>
                        @foreach ($optsMusim as $val => $label)
                            <a class="dropdown-item {{ $musim === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('musim', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $tahun !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $tahun !== '' ? $tahun : 'Year' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $tahun === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('tahun', '') }}">All years</a>
                        @foreach ($optsTahun as $th)
                            <a class="dropdown-item {{ (string) $tahun === (string) $th ? 'is-selected' : '' }}" href="{{ $urlFilter('tahun', (string) $th) }}">{{ $th }}</a>
                        @endforeach
                    </div>
                </details>
            </div>

            <div class="filter-tools">
                <details class="dropdown sort-dropdown">
                    <summary class="sort-select dropdown-trigger">
                        <span>{{ $labelSort }}</span>
                        <svg class="chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu dropdown-menu-right" role="menu">
                        @foreach (['skor' => 'Sort: Popularity', 'judul' => 'Sort: Title', 'tahun' => 'Sort: Year', 'baru' => 'Sort: Newest'] as $val => $label)
                            <a class="dropdown-item {{ $sort === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('sort', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <form class="toolbar-search" role="search" method="GET" action="{{ route('anime.index') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search anime..." aria-label="Cari anime di katalog">
                    @foreach (['genre' => $genre, 'tipe' => $tipe, 'status_tayang' => $statusTayang, 'musim' => $musim, 'tahun' => $tahun, 'sort' => $sort === 'skor' ? '' : $sort] as $k => $v)
                        @if ($v !== '' && $v !== null)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                </form>
            </div>
        </div>

        <div class="result-row">
            <p>
                Showing {{ $anime->firstItem() ?? 0 }}&ndash;{{ $anime->lastItem() ?? 0 }} of {{ number_format($anime->total()) }} anime
            </p>
            <span class="result-source">Updated from Jikan</span>
        </div>

        @if ($anime->isEmpty())
            <div class="empty-panel" data-reveal>
                <h2>Tidak ada anime ditemukan</h2>
                <p>Coba kata kunci lain atau reset filter.</p>
                <a class="btn btn-primary" href="{{ route('anime.index') }}">Lihat semua anime</a>
            </div>
        @else
            <div class="catalog-grid" data-reveal>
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
        <script src="@assetVersi('js/add-to-list.js')" defer></script>
    @endauth
@endpush
