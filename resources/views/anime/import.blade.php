@extends('layouts.app')

@section('title', 'Impor dari Jikan - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Kembali ke koleksi</a>
            <span class="eyebrow-badge">Impor massal</span>
            <h1>Impor dari Jikan</h1>
            <p class="muted">Sumber utama Jikan (MyAnimeList); jika Jikan tidak bisa dihubungi, pencarian otomatis memakai AniList.</p>
        </div>
    </div>

    <section class="panel">
        <div class="anilist-search">
            <label for="import-q">Cari anime di Jikan (MyAnimeList) / cadangan AniList</label>
            <div class="anilist-row">
                <input id="import-q" type="search" placeholder="contoh: Frieren" autocomplete="off">
                <button type="button" id="import-btn" class="btn">Cari</button>
            </div>
            <p id="import-status" class="small muted" hidden></p>
        </div>
        <ul id="import-results" class="import-results"></ul>
        <div class="form-actions">
            <button type="button" id="import-submit" class="btn btn-primary" hidden>Impor yang dipilih</button>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        window.IMPORT_CARI_URL = @json(route('anime.cari-jikan'));
        window.IMPORT_SIMPAN_URL = @json(route('anime.import-jikan'));
        window.IMPORT_BASE = @json(route('anime.index'));
        window.CSRF_TOKEN = @json(csrf_token());
    </script>
    <script src="{{ asset('js/anime-import.js') }}" defer></script>
@endpush
