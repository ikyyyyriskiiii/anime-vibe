@extends('layouts.app')

@section('title', 'Edit Anime - AniVibe')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('anime.index') }}" class="back-link">&larr; Kembali ke koleksi</a>
            <span class="eyebrow-badge">Form anime</span>
            <h1>Edit anime</h1>
        </div>
    </div>

    <form class="form" action="{{ route('anime.update', $anime) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('anime._form', ['submitLabel' => 'Perbarui'])
    </form>
@endsection
