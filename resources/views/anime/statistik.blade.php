@extends('layouts.app')

@section('title', 'Statistik Koleksi')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link muted small">&larr; Kembali ke koleksi</a>
            <h1>Statistik Koleksi</h1>
        </div>
        <div class="head-actions">
            <a class="btn" href="{{ route('anime.export') }}">Ekspor CSV</a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="panel stat-card"><span class="stat-label">Total anime</span><strong class="stat-value">{{ $total }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Selesai</span><strong class="stat-value">{{ $selesai }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Sedang ditonton</span><strong class="stat-value">{{ $sedang }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Favorit</span><strong class="stat-value">{{ $favorit }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Episode ditonton</span><strong class="stat-value">{{ $episodeDitonton }}</strong></div>
        <div class="panel stat-card"><span class="stat-label">Skor rata-rata</span><strong class="stat-value">{{ $skorRata !== null ? number_format($skorRata, 2) : '-' }}</strong></div>
    </div>

    <div class="stat-columns">
        <section class="panel stat-section">
            <h2>Status</h2>
            <ul class="bar-list">
                @php $maksStatus = max(1, max($perStatus)); @endphp
                @foreach ($perStatus as $label => $jumlah)
                    <li>
                        <span class="bar-label">{{ $label }}</span>
                        <span class="bar-track"><span class="bar-fill" style="width: {{ round($jumlah / $maksStatus * 100) }}%"></span></span>
                        <span class="bar-value">{{ $jumlah }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="panel stat-section">
            <h2>Genre teratas</h2>
            @if ($perGenre->isEmpty())
                <p class="muted">Belum ada data genre.</p>
            @else
                <ul class="bar-list">
                    @php $maksGenre = max(1, $perGenre->max()); @endphp
                    @foreach ($perGenre as $genre => $jumlah)
                        <li>
                            <span class="bar-label">{{ $genre }}</span>
                            <span class="bar-track"><span class="bar-fill" style="width: {{ round($jumlah / $maksGenre * 100) }}%"></span></span>
                            <span class="bar-value">{{ $jumlah }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel stat-section">
            <h2>Tahun rilis</h2>
            @if ($perTahun->isEmpty())
                <p class="muted">Belum ada data tahun.</p>
            @else
                <ul class="bar-list">
                    @php $maksTahun = max(1, $perTahun->max()); @endphp
                    @foreach ($perTahun as $tahun => $jumlah)
                        <li>
                            <span class="bar-label">{{ $tahun }}</span>
                            <span class="bar-track"><span class="bar-fill" style="width: {{ round($jumlah / $maksTahun * 100) }}%"></span></span>
                            <span class="bar-value">{{ $jumlah }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel stat-section">
            <h2>Skor tertinggi</h2>
            @if ($skorTertinggi->isEmpty())
                <p class="muted">Belum ada anime yang diberi skor.</p>
            @else
                <ol class="top-list">
                    @foreach ($skorTertinggi as $item)
                        <li>
                            <a href="{{ route('anime.show', $item) }}">{{ $item->judul }}</a>
                            <span class="muted">★ {{ number_format((float) $item->skor, 2) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
