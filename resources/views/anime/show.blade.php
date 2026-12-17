@extends('layouts.app')

@section('title', $anime->judul . ' - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Kembali ke koleksi</a>
            <h1>{{ $anime->judul }}</h1>
            @if ($anime->judul_alternatif)
                <p class="muted">{{ $anime->judul_alternatif }}</p>
            @endif
        </div>
        @can('kelola-anime', $anime)
            <div class="head-actions">
                <a class="btn" href="{{ route('anime.edit', $anime) }}">Edit</a>
                <form class="inline" action="{{ route('anime.destroy', $anime) }}" method="POST" onsubmit="return confirm('Hapus anime ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
            </div>
        @endcan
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
                <div><dt>Skor</dt><dd>{{ $anime->skor !== null ? number_format((float) $anime->skor, 2) : '-' }}</dd></div>
                <div><dt>Episode</dt><dd>{{ $anime->episode ? $anime->episode . ' episode' : 'Belum diketahui' }}</dd></div>
                <div><dt>Status</dt><dd><span class="badge badge-{{ $anime->status_badge }}">{{ $anime->status }}</span>@if ($anime->favorit) <span class="badge badge-fav">&#9733; Favorit</span>@endif</dd></div>
                <div class="fact-wide"><dt>Progres</dt><dd>{{ $anime->episode_ditonton ?? 0 }} / {{ $anime->episode ?? '?' }} episode</dd></div>
            </dl>

            @if ($anime->catatan)
                <div class="synopsis-wrap">
                    <h3>Catatan pribadi</h3>
                    <p class="synopsis">{{ $anime->catatan }}</p>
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

            @if ($anime->rak)
                <p class="muted small">Rak: <a class="link-accent" href="{{ route('rak.index') }}">{{ $anime->rak->nama_rak }}</a></p>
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
            <p class="muted small"><a class="link-accent" href="{{ route('login') }}">Masuk</a> untuk menulis ulasan.</p>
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
@endsection
