@extends('layouts.app')

@section('title', 'Edit Ulasan - AniVibe')

@section('content')
    <div class="container page-narrow">
        <div class="page-head">
            <div>
                <a href="{{ route('anime.show', $ulasan->anime_id) }}" class="back-link">&larr; Kembali ke detail anime</a>
                <span class="eyebrow-badge">Ulasan</span>
                <h1>Edit ulasan</h1>
            </div>
        </div>

        @include('ulasan._form', ['ulasan' => $ulasan, 'action' => route('ulasan.update', $ulasan), 'method' => 'PUT', 'submitLabel' => 'Perbarui'])
    </div>
@endsection
