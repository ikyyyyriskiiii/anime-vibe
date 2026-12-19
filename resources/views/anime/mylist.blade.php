@extends('layouts.app')

@section('title', 'Daftar Saya — AniVibe')
@section('body-class', 'body-mylist')

@section('content')
    <div class="container page-mylist">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Daftar Saya</span>
        </nav>

        <header class="page-head page-head-row" data-reveal>
            <div>
                <h1 class="page-title">Daftar Saya</h1>
                <p class="page-subtitle">Lacak semua yang kamu tonton, skor, dan progresmu.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('anime.index') }}">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Anime
            </a>
        </header>

        <div class="ml-stats" data-reveal>
            <div class="ml-stat"><strong>{{ $stats['total'] }}</strong><span>TOTAL</span></div>
            <div class="ml-stat"><strong>{{ $stats['sedang'] }}</strong><span>SEDANG DITONTON</span></div>
            <div class="ml-stat"><strong>{{ $stats['selesai'] }}</strong><span>SELESAI</span></div>
            <div class="ml-stat"><strong>{{ $stats['belum'] }}</strong><span>BELUM DITONTON</span></div>
            <div class="ml-stat"><strong>{{ $stats['ditunda'] }}</strong><span>DITUNDA</span></div>
            <div class="ml-stat"><strong>{{ $stats['dibatalkan'] }}</strong><span>DIBATALKAN</span></div>
            <div class="ml-stat"><strong>{{ $stats['skor'] !== null ? number_format((float) $stats['skor'], 2) : '-' }}</strong><span>RATA-RATA SKOR</span></div>
            <div class="ml-stat"><strong>{{ $stats['episode'] }}</strong><span>EPISODE</span></div>
        </div>

        @php
            $paramList = array_filter(['status' => $status, 'q' => $q, 'sort' => $sort]);
            $urlList = function (string $key, string $value) use ($paramList) {
                $params = $paramList;
                if ($value === '') {
                    unset($params[$key]);
                } else {
                    $params[$key] = $value;
                }
                return route('my-list', $params);
            };
            $labelSort = ['skor' => 'Urutkan: Skor', 'judul' => 'Urutkan: Judul', 'progres' => 'Urutkan: Progres', 'baru' => 'Urutkan: Terbaru'][$sort] ?? 'Urutkan: Skor';
        @endphp

        <div class="ml-toolbar" data-reveal>
            <div class="ml-tabs">
                <a class="ml-tab {{ $status === '' ? 'is-active' : '' }}" href="{{ route('my-list', array_filter(['q' => $q, 'sort' => $sort])) }}">Semua</a>
                @foreach (['Sedang ditonton', 'Selesai', 'Belum ditonton', 'Ditunda', 'Dibatalkan'] as $s)
                    <a class="ml-tab {{ $status === $s ? 'is-active' : '' }}" href="{{ route('my-list', array_filter(['status' => $s, 'q' => $q, 'sort' => $sort])) }}">{{ $statusLabels[$s] ?? $s }}</a>
                @endforeach
            </div>
            <div class="ml-tools">
                <form class="toolbar-search toolbar-search-sm" role="search" method="GET" action="{{ route('my-list') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari di daftar saya..." aria-label="Cari di Daftar Saya">
                    @if ($status !== '')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    @if ($sort !== 'skor')
                        <input type="hidden" name="sort" value="{{ $sort }}">
                    @endif
                </form>
                <details class="dropdown sort-dropdown sort-dropdown-sm">
                    <summary class="sort-select dropdown-trigger">
                        <span>{{ $labelSort }}</span>
                        <svg class="chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="dropdown-menu dropdown-menu-right" role="menu">
                        @foreach (['skor' => 'Urutkan: Skor', 'judul' => 'Urutkan: Judul', 'progres' => 'Urutkan: Progres', 'baru' => 'Urutkan: Terbaru'] as $val => $label)
                            <a class="dropdown-item {{ $sort === $val ? 'is-selected' : '' }}" href="{{ $urlList('sort', $val) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </details>
            </div>
        </div>

        @if ($daftar->isEmpty())
            <div class="empty-panel" data-reveal>
                <h2>Daftar Saya masih kosong</h2>
                <p>Tambahkan anime dari Katalog untuk mulai melacak progresmu.</p>
                <a class="btn btn-primary" href="{{ route('anime.index') }}">Jelajahi Anime</a>
            </div>
        @else
            <div class="ml-rows" data-reveal>
                @foreach ($daftar as $entri)
                    @php
                        $a = $entri->anime;
                        $metaMl = array_filter([
                            $a->tipe,
                            $a->tahun,
                            $a->episode ? $a->episode . ' eps' : null,
                        ]);
                        $totalEpisode = (int) ($a->episode ?? 0);
                        $ditonton = (int) ($entri->episode_ditonton ?? 0);
                        $persen = $totalEpisode > 0 ? min(100, round($ditonton / $totalEpisode * 100)) : 0;
                    @endphp
                    <article class="ml-row" data-ml-row data-id="{{ $a->id }}"
                        data-judul="{{ $a->judul }}" data-tipe="{{ $a->tipe }}" data-tahun="{{ $a->tahun }}"
                        data-episode-total="{{ $a->episode }}" data-poster="{{ $a->poster_url }}"
                        data-status="{{ $entri->status }}" data-episode="{{ $ditonton }}"
                        data-skor="{{ $entri->skor }}" data-favorit="{{ $entri->favorit ? '1' : '' }}"
                        data-episode-now="{{ $ditonton }}">

                        <a class="ml-poster" href="{{ route('anime.show', $a) }}">
                            <span class="poster-fallback" style="--fb-hue: {{ $a->placeholder_hue }}" aria-hidden="true">{{ $a->initial }}</span>
                            @if ($a->poster_url)
                                <img src="{{ $a->poster_url }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                            @endif
                        </a>

                        <div class="ml-info">
                            <a class="ml-title" href="{{ route('anime.show', $a) }}">{{ $a->judul }}</a>
                            <p class="ml-meta">{{ $metaMl !== [] ? implode(' · ', $metaMl) : '-' }}</p>
                        </div>

                        <div class="ml-progress">
                            <div class="ml-progress-top">
                                <span class="ml-label">EPISODE</span>
                                <span class="ml-count"><span data-progress-text>{{ $ditonton }}</span> / {{ $totalEpisode > 0 ? $totalEpisode : '?' }}</span>
                            </div>
                            <div class="ml-bar"><span class="ml-fill" data-progress-fill style="width: {{ $persen }}%"></span></div>
                            <div class="ml-stepper">
                                <button type="button" class="step-btn" data-step="-1" aria-label="Kurangi episode">-</button>
                                <button type="button" class="step-btn" data-step="1" aria-label="Tambah episode">+</button>
                                <span class="step-hint">Perbarui progres</span>
                            </div>
                        </div>

                        <button type="button" class="ml-status status-{{ strtolower(str_replace(' ', '-', $entri->status)) }}" data-add-anime
                            data-id="{{ $a->id }}" data-judul="{{ $a->judul }}" data-tipe="{{ $a->tipe }}" data-tahun="{{ $a->tahun }}"
                            data-episode-total="{{ $a->episode }}" data-poster="{{ $a->poster_url }}"
                            data-status="{{ $entri->status }}" data-episode="{{ $ditonton }}"
                            data-skor="{{ $entri->skor }}" data-favorit="{{ $entri->favorit ? '1' : '' }}"
                            data-catatan="{{ $entri->catatan }}"
                            aria-label="Ubah status {{ $a->judul }}">
                            <span class="status-dot" aria-hidden="true"></span>
                            <span data-status-text>{{ $entri->status_label }}</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>

                        <div class="ml-score">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="var(--star)" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
                            <span data-score-text>{{ $entri->skor !== null ? (int) round((float) $entri->skor) : '-' }}</span>
                        </div>

                        <button type="button" class="ml-fav {{ $entri->favorit ? 'is-fav' : '' }}" data-fav aria-pressed="{{ $entri->favorit ? 'true' : 'false' }}" aria-label="Tandai favorit">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="{{ $entri->favorit ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        </button>

                        <form class="ml-remove" method="POST" action="{{ route('anime.daftar.hapus', $a) }}" onsubmit="return confirm('Hapus {{ addslashes($a->judul) }} dari Daftar Saya?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ml-del" aria-label="Hapus dari Daftar Saya" title="Hapus dari Daftar Saya">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>

            {{ $daftar->links() }}

            <p class="ml-footer-note">
                Menampilkan {{ $daftar->firstItem() ?? 0 }}&ndash;{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} anime di daftar kamu
            </p>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        window.MY_LIST_LABELS = @json($statusLabels);
    </script>
    <script src="@assetVersi('js/my-list.js')" defer></script>
    <script src="@assetVersi('js/add-to-list.js')" defer></script>
@endpush
