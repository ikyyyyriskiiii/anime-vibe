@extends('layouts.app')

@section('title', 'Rak Saya - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow-badge">Rak pribadi</span>
            <h1>Rak saya</h1>
            <p class="muted">Kelompokkan koleksi anime ke dalam rak pribadi.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('rak.create') }}" class="btn btn-primary">+ Rak baru</a>
        </div>
    </div>

    @if ($rak->isEmpty())
        <div class="panel">
            <p class="muted">Belum ada rak. Buat rak pertama Anda.</p>
        </div>
    @else
        <div class="rak-grid">
            @foreach ($rak as $r)
                <article class="rak-card">
                    <span class="rak-count">{{ $r->anime_count }} anime</span>
                    <h2>{{ $r->nama_rak }}</h2>
                    <p class="muted">{{ $r->deskripsi ?: 'Tanpa deskripsi.' }}</p>
                    <div class="form-actions">
                        <a href="{{ route('rak.edit', $r) }}" class="btn">Edit</a>
                        <form class="inline" action="{{ route('rak.destroy', $r) }}" method="POST" onsubmit="return confirm('Hapus rak ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
