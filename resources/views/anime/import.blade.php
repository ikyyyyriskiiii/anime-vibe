@extends('layouts.app')

@section('title', 'Impor dari Jikan')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link muted small">&larr; Kembali ke koleksi</a>
            <h1>Impor dari Jikan (MyAnimeList)</h1>
            <p class="muted">Sumber utama Jikan; jika Jikan tidak bisa dihubungi, pencarian otomatis memakai AniList.</p>
        </div>
    </div>

    <section class="panel sync-panel">
        <div class="sync-info">
            <h2>Sinkronisasi otomatis katalog</h2>
            <p class="small muted">
                Katalog Jikan tersinkron otomatis setiap hari pukul 03:00 lewat scheduler (anime musim berjalan).
                @if ($syncTerakhir)
                    Terakhir sinkron: <strong>{{ $syncTerakhir }}</strong>
                    @if (!empty($syncRingkasan))
                        &middot; {{ $syncRingkasan['diperbarui'] ?? 0 }} diperbarui, {{ $syncRingkasan['baru'] ?? 0 }} baru
                    @endif
                @else
                    Belum pernah sinkron.
                @endif
            </p>
        </div>
        <button type="button" id="sync-btn" class="btn">Sinkronkan sekarang</button>
        <p id="sync-status" class="small muted sync-status" hidden></p>
    </section>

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
        window.SYNC_URL = @json(route('anime.sync-jikan'));
        window.CSRF_TOKEN = @json(csrf_token());
    </script>
    <script src="{{ asset('js/anime-import.js') }}" defer></script>
    <script src="{{ asset('js/anime-sync.js') }}" defer></script>
@endpush
