@extends('layouts.app')

@section('title', $judulHalaman . ' — AniVibe')
@section('body-class', 'body-catalog')

@section('content')
    <div class="container page-catalog">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>{{ $judulHalaman }}</span>
        </nav>

        <header class="page-head" data-reveal>
            <h1 class="page-title">{{ $judulHalaman }}</h1>
            <p class="page-subtitle">{{ $subJudul }}</p>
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
                'sort' => $sortDiminta,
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
            $labelSort = ['skor' => 'Urutkan: Populer', 'judul' => 'Urutkan: Judul', 'tahun' => 'Urutkan: Tahun', 'baru' => 'Urutkan: Terbaru'][$sort] ?? 'Urutkan: Populer';
            $labelMusim = $optsMusim[$musim] ?? null;
            $filterAktif = $genre !== '' || $tipe !== '' || $statusTayang !== '' || $musim !== '' || $tahun !== '';
        @endphp

        <div class="catalog-toolbar" data-reveal>
            <div class="filter-pills">
                <a class="filter-pill {{ ! $filterAktif ? 'is-active' : '' }}" href="{{ route('anime.index', array_filter(['q' => $q, 'sort' => $sortDiminta])) }}">Semua</a>

                <details class="dropdown pill-dropdown {{ $genre !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $genre !== '' ? $genre : 'Genre' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $genre === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('genre', '') }}">Semua genre</a>
                        @foreach ($genres as $g)
                            <a class="dropdown-item {{ $genre === $g ? 'is-selected' : '' }}" href="{{ $urlFilter('genre', $g) }}">{{ $g }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $tipe !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $tipe !== '' ? $tipe : 'Tipe' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $tipe === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('tipe', '') }}">Semua tipe</a>
                        @foreach ($optsTipe as $t)
                            <a class="dropdown-item {{ $tipe === $t ? 'is-selected' : '' }}" href="{{ $urlFilter('tipe', $t) }}">{{ $t }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $statusTayang !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $statusTayang !== '' ? (['Airing' => 'Sedang Tayang', 'Finished' => 'Selesai', 'Upcoming' => 'Akan Datang'][$statusTayang] ?? $statusTayang) : 'Status' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $statusTayang === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('status_tayang', '') }}">Semua status</a>
                        @foreach (['Airing' => 'Sedang Tayang', 'Finished' => 'Selesai', 'Upcoming' => 'Akan Datang'] as $val => $label)
                            <a class="dropdown-item {{ $statusTayang === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('status_tayang', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $musim !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $labelMusim ?? 'Musim' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $musim === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('musim', '') }}">Semua musim</a>
                        @foreach ($optsMusim as $val => $label)
                            <a class="dropdown-item {{ $musim === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('musim', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="dropdown pill-dropdown {{ $tahun !== '' ? 'is-active' : '' }}">
                    <summary class="filter-pill dropdown-trigger">
                        <span>{{ $tahun !== '' ? $tahun : 'Tahun' }}</span>
                        <svg class="chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item {{ $tahun === '' ? 'is-selected' : '' }}" href="{{ $urlFilter('tahun', '') }}">Semua tahun</a>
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
                        @foreach (['skor' => 'Urutkan: Populer', 'judul' => 'Urutkan: Judul', 'tahun' => 'Urutkan: Tahun', 'baru' => 'Urutkan: Terbaru'] as $val => $label)
                            <a class="dropdown-item {{ $sort === $val ? 'is-selected' : '' }}" href="{{ $urlFilter('sort', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>

                <form class="toolbar-search" id="cari" role="search" method="GET" action="{{ route('anime.index') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari anime..." aria-label="Cari anime di katalog">
                    @foreach (['genre' => $genre, 'tipe' => $tipe, 'status_tayang' => $statusTayang, 'musim' => $musim, 'tahun' => $tahun, 'sort' => $sortDiminta] as $k => $v)
                        @if ($v !== '' && $v !== null)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                </form>
            </div>
        </div>

        <div class="result-row">
            <p>
                Menampilkan {{ $anime->firstItem() ?? 0 }}&ndash;{{ $anime->lastItem() ?? 0 }} dari {{ number_format($anime->total()) }} anime
            </p>
            <span class="result-source">Diperbarui dari Jikan</span>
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
                                aria-label="Tambah {{ $item->judul }} ke Daftar Saya">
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
