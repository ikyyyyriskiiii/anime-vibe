@extends('layouts.app')

@section('title', 'Ubah Ulasan - AniVibe')

@section('content')
    <div class="container page-narrow">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('anime.show', $ulasan->anime_id) }}">{{ $ulasan->anime->judul ?? 'Detail anime' }}</a>
            <span aria-hidden="true">/</span>
            <span>Ubah Ulasan</span>
        </nav>

        <header class="page-head">
            <span class="eyebrow-badge">Ulasan</span>
            <h1 class="page-title">Ubah Ulasan</h1>
            <p class="page-subtitle">{{ $ulasan->anime->judul ?? '' }}</p>
        </header>

        @include('ulasan._form', ['ulasan' => $ulasan, 'action' => route('ulasan.update', $ulasan), 'method' => 'PUT', 'submitLabel' => 'Perbarui'])
    </div>
@endsection

@push('scripts')
    <script src="@assetVersi('js/rating.js')" defer></script>
@endpush
