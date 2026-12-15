@extends('layouts.app')

@section('title', 'Saran Tontonan')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('home') }}" class="back-link muted small">&larr; Kembali ke beranda</a>
            <h1>Saran Tontonan</h1>
            <p class="muted small">Rekomendasi anime dari koleksi yang belum pernah kamu tonton, disesuaikan dengan seleramu.</p>
        </div>
    </div>

    <section class="panel saran-panel">
        <div class="saran-toolbar">
            <button type="button" id="saran-refresh" class="btn btn-primary">Minta saran baru</button>
            <label class="saran-limit">
                Jumlah
                <select id="saran-limit" aria-label="Jumlah saran">
                    <option value="4">4</option>
                    <option value="6" selected>6</option>
                    <option value="8">8</option>
                </select>
            </label>
            <span class="badge {{ $aiSiap ? 'badge-info' : 'badge-muted' }}">
                {{ $aiSiap ? 'Mode AI' : 'Mode lokal (AI belum dikonfigurasi)' }}
            </span>
        </div>
        <p id="saran-status" class="small muted saran-status" hidden></p>
        <div id="saran-note" class="saran-note" hidden></div>
        <div id="saran-acuan" class="saran-acuan" hidden></div>
    </section>

    <div id="saran-grid" class="saran-grid" aria-live="polite"></div>
@endsection

@push('scripts')
    <script>
        window.SARAN_URL = @json(route('anime.saran-data'));
    </script>
    <script src="{{ asset('js/anime-saran.js') }}" defer></script>
@endpush
