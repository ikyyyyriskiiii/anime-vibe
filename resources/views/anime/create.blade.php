@extends('layouts.app')

@section('title', 'Add Anime - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Catalog</a>
            <span class="eyebrow-badge">Admin</span>
            <h1>Add Anime</h1>
            <p class="muted">Tambah entri ke database anime master. Data dari pencarian Jikan/AniList terisi otomatis.</p>
        </div>
    </div>

    <form class="form" action="{{ route('anime.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('anime._form', ['submitLabel' => 'Save'])
    </form>
@endsection
