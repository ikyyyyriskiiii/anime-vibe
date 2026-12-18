@extends('layouts.app')

@section('title', 'Ubah Anime — AniVibe')

@section('content')
    <div class="container page-form">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('anime.index') }}">Katalog</a>
            <span aria-hidden="true">/</span>
            <span>Ubah {{ $anime->judul }}</span>
        </nav>

        <header class="page-head">
            <span class="eyebrow-badge">Admin</span>
            <h1 class="page-title">Ubah Anime</h1>
            <p class="page-subtitle">{{ $anime->judul }}</p>
        </header>

        <form method="POST" action="{{ route('anime.update', $anime) }}" enctype="multipart/form-data" class="panel form-panel">
            @csrf
            @method('PUT')
            @include('anime._form', ['anime' => $anime, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
