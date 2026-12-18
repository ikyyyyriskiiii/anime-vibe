@extends('layouts.app')

@section('title', 'Tambah Anime — AniVibe')

@section('content')
    <div class="container page-form">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('anime.index') }}">Katalog</a>
            <span aria-hidden="true">/</span>
            <span>Tambah Anime</span>
        </nav>

        <header class="page-head">
            <span class="eyebrow-badge">Admin</span>
            <h1 class="page-title">Tambah Anime</h1>
            <p class="page-subtitle">Tambah data master anime baru ke katalog.</p>
        </header>

        <form method="POST" action="{{ route('anime.store') }}" enctype="multipart/form-data" class="panel form-panel">
            @csrf
            @include('anime._form', ['anime' => null, 'submitLabel' => 'Simpan'])
        </form>
    </div>
@endsection
