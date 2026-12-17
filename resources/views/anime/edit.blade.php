@extends('layouts.app')

@section('title', 'Edit Anime — AniVibe')

@section('content')
    <div class="container page-form">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('anime.index') }}">Catalog</a>
            <span aria-hidden="true">/</span>
            <span>Edit {{ $anime->judul }}</span>
        </nav>

        <header class="page-head">
            <h1 class="page-title">Edit Anime</h1>
            <p class="page-subtitle">{{ $anime->judul }}</p>
        </header>

        <form method="POST" action="{{ route('anime.update', $anime) }}" enctype="multipart/form-data" class="panel form-panel">
            @csrf
            @method('PUT')
            @include('anime._form', ['anime' => $anime, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
