@extends('layouts.app')

@section('title', 'Anime Vibe')

@section('main-class', 'layout')

@section('topbar')
    <button type="button" id="random-btn" class="toggle" title="Pilih anime acak dari koleksi">Acak</button>
@endsection

@section('content')
    <section class="results-col" aria-label="Koleksi anime">
        <form class="search panel" id="search-form" role="search" method="GET" action="{{ route('anime.index') }}">
            <label for="search-input">Cari anime di koleksi</label>
            <div class="search-row">
                <input id="search-input" name="q" type="search" value="{{ $q }}" placeholder="Contoh: Frieren, One Piece..." autocomplete="off" spellcheck="false">
                <button type="submit" class="btn-primary">Cari</button>
            </div>
            <div class="filter-row">
                <select id="filter-genre" name="genre" aria-label="Filter genre">
                    <option value="">Semua genre</option>
                    @foreach ($genres as $g)
                        <option value="{{ $g }}" @selected($genre === $g)>{{ $g }}</option>
                    @endforeach
                </select>
                <select id="filter-status" name="status" aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach (['Belum ditonton', 'Sedang ditonton', 'Selesai', 'Ditunda', 'Dibatalkan'] as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <select id="sort-by" name="sort" aria-label="Urutkan">
                    <option value="baru" @selected($sort === 'baru')>Terbaru</option>
                    <option value="judul" @selected($sort === 'judul')>Judul A-Z</option>
                    <option value="skor" @selected($sort === 'skor')>Skor tertinggi</option>
                    <option value="tahun" @selected($sort === 'tahun')>Tahun terbaru</option>
                </select>
                <label class="fav-filter"><input type="checkbox" id="filter-favorit" name="favorit" value="1" @checked(request()->boolean('favorit'))> Favorit saja</label>
            </div>
        </form>

        <div class="results-head">
            <h2 id="results-title">
                @if ($q !== '')
                    Hasil untuk "{{ $q }}"
                @else
                    Koleksi anime
                @endif
            </h2>
            <span class="muted small">{{ number_format($anime->total(), 0, ',', '.') }} judul</span>
        </div>

        <div class="results-status panel" id="results-status" role="status" aria-live="polite" @if ($anime->isNotEmpty()) hidden @endif>
            Belum ada anime yang cocok di koleksi.
        </div>

        <div class="results-grid" id="results-grid">
            @foreach ($anime as $item)
                <button type="button" class="card" data-id="{{ $item->id }}">
                    @if ($item->poster_url)
                        <img class="card-poster" src="{{ $item->poster_url }}" alt="Poster {{ $item->judul }}" loading="lazy" referrerpolicy="no-referrer"
                             onerror="this.onerror=null;this.outerHTML='<div class=&quot;card-poster is-empty&quot;>Tanpa poster</div>'">
                    @else
                        <div class="card-poster is-empty">Tanpa poster</div>
                    @endif
                    <h3 class="card-title">{{ $item->favorit ? '★ ' : '' }}{{ $item->judul }}</h3>
                    <div class="card-meta">
                        <span>{{ $item->skor !== null ? '★ ' . rtrim(rtrim(number_format((float) $item->skor, 2, '.', ''), '0'), '.') : 'Skor -' }}</span>
                        <span>{{ $item->tahun ?: 'Tahun -' }}</span>
                    </div>
                </button>
            @endforeach
        </div>

        @if ($anime->hasPages())
            <div class="pagination-wrap">
                {{ $anime->links() }}
            </div>
        @endif
    </section>

    <section class="detail-col" aria-label="Detail anime">
        <article class="panel detail" id="detail-panel">
            <div class="detail-state" id="detail-empty">
                <h2>Detail anime</h2>
                <p class="muted">Pilih salah satu kartu untuk melihat detail dan mengganti latar halaman.</p>
            </div>

            <div id="detail-content" hidden>
                <p class="eyebrow">Detail anime</p>
                <h2 id="detail-title"></h2>

                <dl class="facts">
                    <div><dt>Skor</dt><dd id="detail-score"></dd></div>
                    <div><dt>Episode</dt><dd id="detail-episodes"></dd></div>
                    <div><dt>Status</dt><dd id="detail-status"></dd></div>
                    <div><dt>Tahun</dt><dd id="detail-year"></dd></div>
                </dl>

                <p class="detail-alt" id="detail-alt" hidden></p>

                <div class="genres" id="detail-genres" aria-label="Genre"></div>

                <div class="progres-box">
                    <label for="detail-progres">Progres episode</label>
                    <div class="progres-row">
                        <input id="detail-progres" type="number" min="0" max="10000" placeholder="0">
                        <span class="muted" id="detail-progres-total"></span>
                        <button type="button" class="btn" id="detail-progres-save">Simpan</button>
                    </div>
                </div>

                <div class="synopsis-wrap">
                    <h3>Sinopsis</h3>
                    <p id="detail-synopsis" class="synopsis"></p>
                </div>

                <div class="synopsis-wrap" id="detail-catatan-wrap" hidden>
                    <h3>Catatan pribadi</h3>
                    <p id="detail-catatan" class="synopsis"></p>
                </div>

                <div class="detail-actions">
                    <button type="button" class="btn" id="detail-favorit">☆ Favorit</button>
                    <a id="detail-link" class="detail-link" href="#">Lihat halaman</a>
                    <a id="detail-edit" class="btn" href="#">Edit</a>
                    <form id="detail-delete" class="inline" method="POST" onsubmit="return confirm('Hapus anime ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        </article>
    </section>
@endsection

@push('scripts')
    <script>
        window.ANIME_DATA = @json($anime->items(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        window.ANIME_BASE = @json(url('/anime'));
        window.ANIME_ACAK_URL = @json(route('anime.acak'));
        window.CSRF_TOKEN = @json(csrf_token());
    </script>
    <script src="{{ asset('js/anime-index.js') }}" defer></script>
@endpush
