@extends('layouts.app')

@section('title', 'Tambah Anime - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Kembali ke koleksi</a>
            <span class="eyebrow-badge">Form anime</span>
            <h1>Tambah anime</h1>
        </div>
    </div>

    <form class="form" action="{{ route('anime.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('anime._form', ['submitLabel' => 'Simpan'])
    </form>
@endsection
