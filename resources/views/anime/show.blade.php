@extends('layouts.app')

@section('title', $anime->judul . ' - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Catalog</a>
            <h1>{{ $anime->judul }}</h1>
            @if ($anime->judul_alternatif)
                <p class="muted">{{ $anime->judul_alternatif }}</p>
            @endif
        </div>
        <div class="head-actions">
            @auth
                @if ($myEntry)
                    <button type="button" class="btn btn-primary"
                            data-add-anime
                            data-id="{{ $anime->id }}"
                            data-judul="{{ $anime->judul }}"
                            data-status="{{ $myEntry->status }}"
                            data-episode="{{ $myEntry->episode_ditonton }}"
                            data-skor="{{ $myEntry->skor }}"
                            data-favorit="{{ $myEntry->favorit ? '1' : '' }}">Edit di My List</button>
                @else
                    <button type="button" class="btn btn-primary"
                            data-add-anime
                            data-id="{{ $anime->id }}"
                            data-judul="{{ $anime->judul }}">Add to My List</button>
                @endif
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Sign in untuk Add to My List</a>
            @endauth

            @can('kelola-anime', $anime)
                <a class="btn" href="{{ route('anime.edit', $anime) }}">Edit</a>
                <form class="inline" action="{{ route('anime.destroy', $anime) }}" method="POST" onsubmit="return confirm('Hapus anime ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
            @endcan
        </div>
    </div>

    <article class="detail-card">
        <div class="detail-poster">
            @if ($anime->poster_url)
                <img src="{{ $anime->poster_url }}" alt="Poster {{ $anime->judul }}" referrerpolicy="no-referrer"
                     onerror="this.onerror=null;this.outerHTML='<div class=&quot;thumb-empty&quot;>Tanpa poster</div>'">
            @else
                <div class="thumb-empty">Tanpa poster</div>
            @endif
        </div>

        <div class="detail-info">
            <dl class="facts detail-facts">
                <div><dt>Tahun</dt><dd>{{ $anime->tahun ?? '-' }}</dd></div>
                <div><dt>Skor</dt><dd><span class="score-star">&#9733;</span> {{ $anime->skor !== null ? number_format((float) $anime->skor, 2) : '-' }}</dd></div>
                <div><dt>Episode</dt><dd>{{ $anime->episode ? $anime->episode . ' episode' : 'Belum diketahui' }}</dd></div>
                @if ($myEntry)
                    <div><dt>Statusku</dt><dd><span class="badge badge-{{ $myEntry->status_badge }}">{{ $myEntry->status }}</span>@if ($myEntry->favorit) <span class="badge badge-fav">&#9733; Favorit</span>@endif</dd></div>
                    <div class="fact-wide"><dt>Progres</dt><dd>{{ $myEntry->episode_ditonton ?? 0 }} / {{ $anime->episode ?? '?' }} episode @if ($myEntry->skor !== null) &middot; Skorku {{ number_format((float) $myEntry->skor, 2) }} @endif</dd></div>
                @endif
            </dl>

            @if ($myEntry && $myEntry->catatan)
                <div class="synopsis-wrap">
                    <h3>Catatan pribadi</h3>
                    <p class="synopsis">{{ $myEntry->catatan }}</p>
                </div>
            @endif

            <div class="genres">
                @forelse ($anime->genre_list as $g)
                    <span class="genre-chip">{{ $g }}</span>
                @empty
                    <span class="genre-chip">Tanpa genre</span>
                @endforelse
            </div>

            <div class="synopsis-wrap">
                <h3>Sinopsis</h3>
                <p class="synopsis">{{ $anime->sinopsis ?: 'Sinopsis belum diisi.' }}</p>
            </div>

            @if ($anime->trailer_youtube_id)
                <h3 class="trailer-title">Trailer</h3>
                <div class="trailer">
                    <iframe src="https://www.youtube.com/embed/{{ $anime->trailer_youtube_id }}"
                            title="Trailer {{ $anime->judul }}"
                            allow="autoplay; encrypted-media; picture-in-picture"
                            allowfullscreen loading="lazy"></iframe>
                </div>
            @endif
        </div>
    </article>

    <section class="panel ulasan-panel" id="ulasan">
        <h2 class="display-h3">Ulasan ({{ $anime->ulasan->count() }})</h2>

        @auth
            <details class="ulasan-tambah">
                <summary class="btn">+ Tulis ulasan</summary>
                @include('ulasan._form', ['ulasan' => null, 'action' => route('ulasan.store', $anime), 'method' => 'POST', 'submitLabel' => 'Simpan ulasan'])
            </details>
        @else
            <p class="muted small"><a class="link-accent" href="{{ route('login') }}">Sign in</a> untuk menulis ulasan.</p>
        @endauth

        @if ($anime->ulasan->isNotEmpty())
            <div class="review-list">
                @foreach ($anime->ulasan as $u)
                    <article class="ulasan-item">
                        <div class="ulasan-head">
                            <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($u->user->name ?? 'P', 0, 1)) }}</span>
                            <strong>{{ $u->user->name ?? 'Pengguna' }}</strong>
                            <span class="badge badge-fav">&#9733; {{ $u->rating }}/10</span>
                            @if ($u->tanggal_tonton)
                                <span class="muted small">{{ $u->tanggal_tonton->format('d M Y') }}</span>
                            @endif
                        </div>
                        @if ($u->komentar)
                            <p>{{ $u->komentar }}</p>
                        @endif
                        @if ($u->foto_hasil)
                            <img class="ulasan-foto" src="{{ asset('storage/' . $u->foto_hasil) }}" alt="Foto ulasan {{ $u->user->name ?? '' }}">
                        @endif
                        @can('kelola-ulasan', $u)
                            <div class="form-actions">
                                <a href="{{ route('ulasan.edit', $u) }}" class="btn">Edit</a>
                                <form class="inline" action="{{ route('ulasan.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus ulasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </div>
                        @endcan
                    </article>
                @endforeach
            </div>
        @else
            <p class="muted">Belum ada ulasan untuk anime ini.</p>
        @endif
    </section>

    @auth
        @include('anime._modal-tambah')
    @endauth
@endsection

@push('scripts')
    @auth
        <script>
            window.ANIME_BASE = @json(url('/anime'));
            window.CSRF_TOKEN = @json(csrf_token());
        </script>
        <script src="{{ asset('js/add-to-list.js') }}" defer></script>
    @endauth
@endpush
