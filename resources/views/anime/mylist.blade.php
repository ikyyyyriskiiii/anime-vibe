@extends('layouts.app')

@section('title', 'My List - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow-badge">Personal</span>
            <h1>My List</h1>
            <p class="muted">{{ $stats['total'] }} judul di daftarmu.</p>
        </div>
        <div class="head-actions">
            <a class="btn btn-primary" href="{{ route('anime.index') }}">+ Add from Catalog</a>
        </div>
    </div>

    <section class="stat-grid stat-grid-4" aria-label="Ringkasan My List">
        <div class="stat-card"><span class="stat-label">Total</span><strong class="stat-value">{{ $stats['total'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Sedang ditonton</span><strong class="stat-value">{{ $stats['sedang'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Selesai</span><strong class="stat-value">{{ $stats['selesai'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Belum ditonton</span><strong class="stat-value">{{ $stats['belum'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Ditunda</span><strong class="stat-value">{{ $stats['ditunda'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Dibatalkan</span><strong class="stat-value">{{ $stats['dibatalkan'] }}</strong></div>
        <div class="stat-card"><span class="stat-label">Skor rata-rata</span><strong class="stat-value">{{ $stats['skor'] !== null ? number_format($stats['skor'], 2) : '-' }}</strong></div>
        <div class="stat-card"><span class="stat-label">Episode ditonton</span><strong class="stat-value">{{ $stats['episode'] }}</strong></div>
    </section>

    <nav class="tab-row" aria-label="Filter status">
        <a class="tab-pill {{ $status === '' ? 'is-active' : '' }}" href="{{ route('my-list') }}">Semua</a>
        @foreach ($statuses as $s)
            <a class="tab-pill {{ $status === $s ? 'is-active' : '' }}" href="{{ route('my-list', ['status' => $s]) }}">{{ $s }}</a>
        @endforeach
    </nav>

    @if ($daftar->isEmpty())
        <div class="panel">
            <p class="muted">Belum ada anime di daftarmu. <a class="link-accent" href="{{ route('anime.index') }}">Cari di Catalog</a> lalu tekan tombol + untuk menambah.</p>
        </div>
    @else
        <div class="mylist" id="my-list">
            @foreach ($daftar as $item)
                @php $anime = $item->anime; @endphp
                @if ($anime)
                    <article class="list-card" data-id="{{ $anime->id }}">
                        <a class="list-poster" href="{{ route('anime.show', $anime) }}">
                            @if ($anime->poster_url)
                                <img src="{{ $anime->poster_url }}" alt="Poster {{ $anime->judul }}" loading="lazy" referrerpolicy="no-referrer"
                                     onerror="this.onerror=null;this.outerHTML='<div class=&quot;thumb-empty&quot;>Tanpa poster</div>'">
                            @else
                                <div class="thumb-empty">Tanpa poster</div>
                            @endif
                        </a>

                        <div class="list-main">
                            <a class="list-title" href="{{ route('anime.show', $anime) }}">{{ $anime->judul }}</a>
                            <div class="list-meta">
                                <span>{{ $anime->tahun ?: 'Tahun -' }}</span>
                                <span>{{ $anime->episode ? $anime->episode . ' eps' : '? eps' }}</span>
                                <span class="status-pill status-{{ $item->status_badge }}" data-status-pill>
                                    <span class="status-dot"></span>
                                    <span data-status-text>{{ $item->status }}</span>
                                </span>
                            </div>

                            <div class="progress-row">
                                <div class="progress-track"><span class="progress-fill" data-progress style="width: {{ $item->progres_persen }}%"></span></div>
                                <input class="progress-input" type="number" min="0" max="{{ $anime->episode ?? 10000 }}"
                                       value="{{ $item->episode_ditonton ?? 0 }}"
                                       aria-label="Episode ditonton {{ $anime->judul }}" data-progress-input>
                                <span class="progress-total">/ {{ $anime->episode ?? '?' }}</span>
                                <button type="button" class="btn" data-progress-save>Save</button>
                            </div>
                        </div>

                        <div class="list-side">
                            <span class="list-score"><span class="score-star">&#9733;</span> {{ $item->skor !== null ? rtrim(rtrim(number_format((float) $item->skor, 2, '.', ''), '0'), '.') : '-' }}</span>
                            <button type="button" class="icon-btn" data-fav aria-pressed="{{ $item->favorit ? 'true' : 'false' }}" aria-label="Favorit {{ $anime->judul }}">{{ $item->favorit ? '★' : '☆' }}</button>
                            <button type="button" class="btn"
                                    data-add-anime
                                    data-id="{{ $anime->id }}"
                                    data-judul="{{ $anime->judul }}"
                                    data-status="{{ $item->status }}"
                                    data-episode="{{ $item->episode_ditonton }}"
                                    data-skor="{{ $item->skor }}"
                                    data-favorit="{{ $item->favorit ? '1' : '' }}"
                                    data-catatan="{{ $item->catatan }}">Edit</button>
                            <form class="inline" action="{{ route('anime.daftar.hapus', $anime) }}" method="POST" onsubmit="return confirm('Hapus anime ini dari My List?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>

        @if ($daftar->hasPages())
            <div class="pagination-wrap">
                {{ $daftar->links() }}
            </div>
        @endif

        @include('anime._modal-tambah')
    @endif
@endsection

@push('scripts')
    <script>
        window.ANIME_BASE = @json(url('/anime'));
        window.CSRF_TOKEN = @json(csrf_token());
    </script>
    <script src="{{ asset('js/add-to-list.js') }}" defer></script>
    <script src="{{ asset('js/my-list.js') }}" defer></script>
@endpush
