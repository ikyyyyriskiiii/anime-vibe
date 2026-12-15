@extends('layouts.app')

@section('title', 'Rak Saya')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rak Saya</h1>
            <p class="muted small">Kelompokkan koleksi anime ke dalam rak pribadi.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('rak.create') }}" class="btn btn-primary">+ Rak Baru</a>
        </div>
    </div>

    <div class="stat-columns">
        @forelse ($rak as $r)
            <article class="panel stat-section">
                <h2>{{ $r->nama_rak }}</h2>
                <p class="muted small">{{ $r->deskripsi ?: 'Tanpa deskripsi.' }}</p>
                <p class="muted small">{{ $r->anime_count }} anime di rak ini.</p>
                <div class="form-actions">
                    <a href="{{ route('rak.edit', $r) }}" class="btn">Edit</a>
                    <form class="inline" action="{{ route('rak.destroy', $r) }}" method="POST" onsubmit="return confirm('Hapus rak ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="muted">Belum ada rak. Buat rak pertama Anda.</p>
        @endforelse
    </div>
@endsection
